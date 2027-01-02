<?php

namespace App\Http\Controllers;

use App\Enums\InvitationStatus;
use App\Http\Requests\InvitationTabRequest;
use App\Models\Invitation;
use App\Models\InvitationMusic;
use App\Models\MusicTrack;
use App\Models\Template;
use App\Models\User;
use App\Models\UserPackageSubscription;
use App\Services\AccessService;
use App\Services\InvitationImageOptimizer;
use App\Services\InvitationMediaService;
use App\Services\InvitationRenderer;
use App\Services\TemplateVisualConfigurationService;
use App\Support\GuidedBuilderManifest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class UserInvitationController extends Controller
{
    public function __construct(private readonly InvitationRenderer $renderer) {}

    public function index(): View
    {
        $invitations = Invitation::query()
            ->with(['template:id,name,slug'])
            ->withCount('guests')
            ->where('user_id', auth()->id())
            ->latest()
            ->paginate(20);

        return view('mockup.user.invitations', ['invitations' => $invitations]);
    }

    public function create(
        Request $request,
        AccessService $access,
        TemplateVisualConfigurationService $visualConfigurations
    ): RedirectResponse
    {
        $attributes = $request->validate([
            'template_id' => ['nullable', 'integer', 'exists:templates,id'],
        ]);
        $userId = (int) $request->user()->id;
        $template = isset($attributes['template_id'])
            ? Template::query()->where('is_active', true)->findOrFail($attributes['template_id'])
            : $access->accessibleTemplates($userId)->first();
        abort_unless($template, 403);
        $templateVersion = $template->source_type === 'dynamic'
            ? $template->currentVersion()->firstOrFail()
            : null;

        return DB::transaction(function () use (
            $request,
            $access,
            $template,
            $templateVersion,
            $visualConfigurations,
            $userId
        ): RedirectResponse {
            User::query()->whereKey($userId)->lockForUpdate()->firstOrFail();
            $access->claimTemplate($userId, $template);

            $activeSubscription = UserPackageSubscription::query()
                ->active()
                ->where('user_id', $userId)
                ->with(['package', 'order.items'])
                ->lockForUpdate()
                ->first();
            $invitationQuota = $activeSubscription?->quota('invitation_quota');
            if ($activeSubscription && $invitationQuota !== null && $request->user()->invitations()->count() >= $invitationQuota) {
                throw ValidationException::withMessages([
                    'invitation' => 'Kuota undangan paket aktif Anda telah habis.',
                ]);
            }

            $base = Str::slug($template->name.'-undangan');
            $slug = $base;
            $counter = 1;
            while (Invitation::where('slug', $slug)->exists()) {
                $slug = $base.'-'.$counter++;
            }

            $invitation = Invitation::create([
                'user_id' => $userId,
                'template_id' => $template->id,
                'title' => $template->name,
                'slug' => $slug,
                'event_type' => 'Wedding',
                'status' => InvitationStatus::Draft,
                'guest_name' => 'Nama Tamu',
                'template_version_id' => $templateVersion?->id,
            ]);
            $visualSchema = $visualConfigurations->configurationForTemplate($template);
            $invitation->contents()->create([
                'tab' => 'pengaturan-tampilan',
                'data' => [
                    'theme' => $visualConfigurations->defaultValues($visualSchema),
                    'visual_schema' => $visualSchema,
                ],
            ]);

            return redirect()->route('invitation.editor', $invitation);
        });
    }

    public function editor(
        Invitation $invitation,
        TemplateVisualConfigurationService $visualConfigurations
    ): View
    {
        Gate::authorize('view', $invitation);
        $invitation->load([
            'template', 'contents', 'events', 'stories',
            'galleries', 'music', 'giftAccounts', 'templateVersion',
        ]);
        $visualSchema = $visualConfigurations->configurationForInvitation($invitation);

        return view('mockup.user.editor', [
            'invitation' => $invitation,
            'editorData' => $invitation->contents->keyBy('tab')->map(fn ($content) => $content->data)->all(),
            'musicLibrary' => $this->musicLibrary($invitation),
            'visualConfig' => $visualSchema,
            'visualValues' => $visualConfigurations->editorValues($invitation, $visualSchema),
            // The manifest carries the server-evaluated task state (Phase 3.4);
            // the already-resolved visual schema is passed in so the evaluator
            // does not recompute it.
            'guide' => GuidedBuilderManifest::for($invitation, $visualSchema),
        ]);
    }

    private function musicLibrary(Invitation $invitation): array
    {
        $invitationIds = Invitation::query()
            ->where('user_id', $invitation->user_id)
            ->pluck('id');
        $tracks = [];

        foreach (InvitationMusic::query()->whereIn('invitation_id', $invitationIds)->get() as $music) {
            if ($music->path && Storage::disk('public')->exists($music->path)) {
                $tracks[$music->path] = [
                    'path' => $music->path,
                    'title' => $music->title ?: pathinfo($music->path, PATHINFO_FILENAME),
                ];
            }
        }

        foreach ($invitationIds as $invitationId) {
            foreach (Storage::disk('public')->files('invitations/'.$invitationId.'/media') as $path) {
                if (! in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), ['mp3', 'mpga', 'ogg', 'oga', 'wav', 'wave'], true)) {
                    continue;
                }

                $tracks[$path] ??= [
                    'path' => $path,
                    'title' => pathinfo($path, PATHINFO_FILENAME),
                ];
            }
        }

        foreach (MusicTrack::query()->active()->orderBy('sort_order')->orderBy('title')->get(['title', 'artist', 'audio_path']) as $track) {
            $tracks[$track->audio_path] = [
                'path' => $track->audio_path,
                'title' => $track->title.' — '.$track->artist,
            ];
        }

        return array_values($tracks);
    }

    public function uploadMedia(Request $request, Invitation $invitation, InvitationImageOptimizer $imageOptimizer): JsonResponse
    {
        Gate::authorize('update', $invitation);
        $fileRules = ['required', 'file'];
        if ($request->input('kind') === 'audio') {
            $fileRules[] = 'mimetypes:audio/mpeg,audio/ogg,audio/wav,audio/x-wav';
            $fileRules[] = 'extensions:mp3,mpga,ogg,oga,wav,wave';
            $fileRules[] = 'max:15360';
        } else {
            $fileRules[] = 'image';
            $fileRules[] = 'mimes:jpg,jpeg,png,webp';
            $fileRules[] = 'extensions:jpg,jpeg,png,webp';
            $fileRules[] = 'max:5120';
        }
        $attributes = $request->validate([
            'kind' => ['required', 'string', 'in:image,audio'],
            'file' => $fileRules,
        ]);
        $file = $attributes['file'];
        $optimizedImage = $attributes['kind'] === 'image' ? $imageOptimizer->optimize($file) : null;
        $path = $file->store('invitations/'.$invitation->id.'/media', 'public');
        if (! is_string($path) || $path === '') {
            throw new RuntimeException('Media undangan tidak dapat disimpan.');
        }
        if ($optimizedImage !== null) {
            try {
                if (! Storage::disk('public')->put($path, $optimizedImage)) {
                    throw new RuntimeException('Gambar hasil optimasi tidak dapat disimpan.');
                }
            } catch (Throwable $exception) {
                try {
                    if (! Storage::disk('public')->delete($path)) {
                        Log::warning('Failed invitation image upload left a file that could not be removed.', ['path' => $path]);
                    }
                } catch (Throwable $cleanupException) {
                    report($cleanupException);
                }

                throw $exception;
            }
        }

        return response()->json([
            'path' => $path,
            'url' => Storage::disk('public')->url($path),
        ], 201);
    }

    public function saveTab(
        InvitationTabRequest $request,
        Invitation $invitation,
        string $tab,
        AccessService $access,
        InvitationMediaService $media,
        TemplateVisualConfigurationService $visualConfigurations
    ): JsonResponse {
        Gate::authorize('update', $invitation);
        $previousSlug = $invitation->slug;
        $data = $request->validated();
        $previousMediaPaths = $media->pathsForTab($invitation, $tab);

        DB::transaction(function () use ($invitation, $tab, $access, $data, $visualConfigurations): void {
            if ($tab === 'data-utama') {
                $invitation->fill(array_intersect_key($data, array_flip([
                    'title', 'slug', 'event_type', 'guest_name',
                ])))->save();
                $this->saveContent($invitation, $tab, $data);
            } elseif (in_array($tab, [
                'profil-pasangan-pengundang', 'foto-utama', 'detail-acara', 'lokasi',
                'cerita-perjalanan', 'galeri-foto', 'musik', 'susunan-acara',
                'ucapan', 'amplop-digital', 'daftar-rekening', 'pengaturan-tampilan',
                'seo-url', 'quote', 'streaming', 'custom-fields',
            ], true)) {
                if ($tab === 'custom-fields') {
                    $version = $invitation->templateVersion;
                    abort_unless($version, 422, 'Undangan ini tidak menggunakan editable components dinamis.');
                    $values = collect($version->components)
                        ->where('active', true)
                        ->mapWithKeys(fn (array $component) => [$component['key'] => $component['default']])
                        ->all();
                    $data['custom_fields'] = array_merge($values, $data['custom_fields'] ?? []);
                }

                if ($tab === 'seo-url' && array_key_exists('slug', $data)) {
                    $invitation->forceFill(['slug' => $data['slug']])->save();
                }

                if ($tab === 'cerita-perjalanan') {
                    $invitation->stories()->delete();
                    foreach ($data['stories'] ?? [] as $index => $story) {
                        $invitation->stories()->create($story + ['sort_order' => $index]);
                    }
                }
                if ($tab === 'galeri-foto') {
                    User::query()->whereKey($invitation->user_id)->lockForUpdate()->firstOrFail();
                    $gallery = $data['gallery'] ?? [];
                    $access->assertGalleryQuota($invitation, count($gallery));
                    $invitation->galleries()->delete();
                    foreach ($gallery as $index => $photo) {
                        $invitation->galleries()->create($photo + ['sort_order' => $index]);
                    }
                }
                if ($tab === 'musik' && array_key_exists('music', $data)) {
                    $invitation->music()->delete();
                    if (! in_array($data['music']['source_type'], ['youtube', 'none'], true)) {
                        $music = array_intersect_key($data['music'], array_flip([
                            'title', 'path', 'autoplay',
                        ]));
                        $music['music_track_id'] = MusicTrack::query()
                            ->where('audio_path', $music['path'])
                            ->value('id');
                        $invitation->music()->create($music);
                    }
                }
                if ($tab === 'susunan-acara') {
                    $invitation->events()->delete();
                    foreach ($data['events'] ?? [] as $index => $event) {
                        $invitation->events()->create($event + ['sort_order' => $index]);
                    }
                }
                if ($tab === 'rsvp') {
                    $invitation->forceFill([
                        'rsvp_enabled' => $data['rsvp_enabled'],
                        'rsvp_maybe_enabled' => $data['rsvp_enabled'] ? $data['rsvp_maybe_enabled'] : false,
                    ])->save();
                }
                if ($tab === 'ucapan' && array_key_exists('wishes_enabled', $data)) {
                    $invitation->forceFill(['wishes_enabled' => $data['wishes_enabled']])->save();
                }
                if (in_array($tab, ['amplop-digital', 'daftar-rekening'], true)) {
                    $invitation->giftAccounts()->delete();
                    foreach ($data['gift_accounts'] ?? [] as $account) {
                        $invitation->giftAccounts()->create($account);
                    }
                }
                if ($tab === 'pengaturan-tampilan') {
                    $visualSchema = $visualConfigurations->configurationForInvitation($invitation);
                    $data['theme'] = $visualConfigurations->validateUserSubmission(
                        $invitation,
                        $data['theme'],
                        $visualSchema
                    );
                    $data['visual_schema'] = $visualSchema;
                }
                $this->saveContent($invitation, $tab, $data);
            } elseif ($tab === 'rsvp') {
                $invitation->forceFill([
                    'rsvp_enabled' => $data['rsvp_enabled'],
                    'rsvp_maybe_enabled' => $data['rsvp_enabled'] ? $data['rsvp_maybe_enabled'] : false,
                ])->save();
                $this->saveContent($invitation, $tab, $data);
            } else {
                throw ValidationException::withMessages(['tab' => 'Bagian editor tidak tersedia. Muat ulang halaman dan coba lagi.']);
            }
        });

        $media->deleteUnused($invitation, $previousMediaPaths);
        Cache::forget('invitation.public.'.$previousSlug);
        Cache::forget('invitation.public.'.$invitation->slug);

        // Reload with fresh relations so progress evaluation reflects the saved data.
        $invitation = Invitation::query()
            ->with(['contents', 'events', 'stories', 'galleries', 'music', 'giftAccounts', 'templateVersion', 'template'])
            ->findOrFail($invitation->id);

        $visualSchema = $visualConfigurations->configurationForInvitation($invitation);
        $guide = GuidedBuilderManifest::for($invitation, $visualSchema);

        // Task completion states: authoritative server-evaluated { taskId => bool }.
        $taskCompletion = [];
        foreach ($guide['tasks'] as $task) {
            $taskCompletion[$task['id']] = ($task['completed'] ?? false) === true;
        }

        return response()->json([
            'saved' => true,
            'status' => 'Tersimpan',
            'progress' => $guide['progress'],
            'contentReady' => $guide['contentReady'],
            'taskCompletion' => $taskCompletion,
        ]);
    }

    private function saveContent(Invitation $invitation, string $tab, array $data): void
    {
        $invitation->contents()->updateOrCreate(['tab' => $tab], ['data' => $data]);
    }

    public function publish(Invitation $invitation): RedirectResponse
    {
        Gate::authorize('publish', $invitation);
        $this->validatePublishContent($invitation);
        $invitation->update(['status' => InvitationStatus::Published, 'published_at' => now()]);
        Cache::forget('invitation.public.'.$invitation->slug);

        return back()->with('success', 'Undangan berhasil dipublikasikan.');
    }

    private function validatePublishContent(Invitation $invitation): void
    {
        if ($invitation->template_version_id) {
            $version = $invitation->templateVersion;
            if (! $version) {
                throw ValidationException::withMessages([
                    'publish' => 'Versi template tidak tersedia. Hubungi admin sebelum mempublikasikan undangan.',
                ]);
            }

            $customContent = $invitation->contents()
                ->where('tab', 'custom-fields')
                ->value('data');
            $savedFields = is_array($customContent) && is_array($customContent['custom_fields'] ?? null)
                ? $customContent['custom_fields']
                : [];
            $missingFields = collect($version->components)
                ->filter(fn (array $component): bool => ($component['active'] ?? false) && ($component['required'] ?? false))
                ->filter(fn (array $component): bool => blank(
                    $savedFields[$component['key']] ?? $component['default'] ?? null
                ))
                ->pluck('label')
                ->all();

            if ($missingFields !== []) {
                throw ValidationException::withMessages([
                    'publish' => 'Lengkapi komponen wajib template: '.implode(', ', $missingFields).'.',
                ]);
            }

            return;
        }

        $profileContent = $invitation->contents()
            ->where('tab', 'profil-pasangan-pengundang')
            ->value('data');
        $profile = is_array($profileContent) && is_array($profileContent['couple'] ?? null)
            ? $profileContent['couple']
            : [];
        $coupleNamesAreComplete = count($profile) === 2
            && ! blank($profile[0]['name'] ?? null)
            && ! blank($profile[0]['nickname'] ?? null)
            && ! blank($profile[1]['name'] ?? null)
            && ! blank($profile[1]['nickname'] ?? null);
        $event = $invitation->events()->orderBy('sort_order')->first();
        $eventIsComplete = $event
            && $event->starts_at
            && (! blank($event->venue_name) || ! blank($event->address));

        if (! $coupleNamesAreComplete || ! $eventIsComplete) {
            throw ValidationException::withMessages([
                'publish' => 'Lengkapi nama dan nama panggilan kedua mempelai serta tanggal, waktu, dan lokasi minimal satu acara sebelum mempublikasikan undangan.',
            ]);
        }
    }

    public function unpublish(Invitation $invitation): RedirectResponse
    {
        Gate::authorize('update', $invitation);
        $invitation->update(['status' => InvitationStatus::Draft]);
        Cache::forget('invitation.public.'.$invitation->slug);

        return back()->with('success', 'Undangan kembali menjadi draf.');
    }

    public function destroy(Invitation $invitation): RedirectResponse
    {
        Gate::authorize('delete', $invitation);
        $slug = $invitation->slug;
        $invitation->delete();
        Cache::forget('invitation.public.'.$slug);

        return redirect()->route('invitation.index')->with('success', 'Undangan berhasil dihapus.');
    }
}
