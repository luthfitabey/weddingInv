<?php

namespace App\Http\Controllers;

use App\Enums\InvitationStatus;
use App\Http\Requests\InvitationTabRequest;
use App\Models\Invitation;
use App\Models\Template;
use App\Models\User;
use App\Models\UserPackageSubscription;
use App\Services\AccessService;
use App\Services\InvitationRenderer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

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

    public function create(Request $request, AccessService $access): RedirectResponse
    {
        $attributes = $request->validate([
            'template_id' => ['nullable', 'integer', 'exists:templates,id'],
        ]);
        $userId = (int) $request->user()->id;
        $template = isset($attributes['template_id'])
            ? Template::query()->where('is_active', true)->findOrFail($attributes['template_id'])
            : $access->accessibleTemplates($userId)->first();
        abort_unless($template, 403);

        return DB::transaction(function () use ($request, $access, $template, $userId): RedirectResponse {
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
            ]);

            return redirect()->route('invitation.editor', $invitation);
        });
    }

    public function editor(Invitation $invitation): View
    {
        Gate::authorize('view', $invitation);

        return view('mockup.user.editor', [
            'invitation' => $invitation->load([
                'template', 'contents', 'events', 'stories',
                'galleries', 'music', 'giftAccounts',
            ]),
        ]);
    }

    public function saveTab(InvitationTabRequest $request, Invitation $invitation, string $tab, AccessService $access): JsonResponse
    {
        Gate::authorize('update', $invitation);

        DB::transaction(function () use ($request, $invitation, $tab, $access) {
            $data = $request->validated();
            if ($tab === 'galeri-foto' && array_key_exists('gallery', $data)) {
                User::query()->whereKey($invitation->user_id)->lockForUpdate()->firstOrFail();
                $access->assertGalleryQuota($invitation, count($data['gallery']));
            }
            $invitation->contents()->updateOrCreate(['tab' => $tab], ['data' => $data]);

            if (in_array($tab, ['lokasi', 'susunan-acara'], true) && array_key_exists('events', $data)) {
                $invitation->events()->delete();
                foreach ($data['events'] as $index => $event) {
                    $invitation->events()->create($event + ['sort_order' => $index]);
                }
            }
            if ($tab === 'cerita-perjalanan' && array_key_exists('stories', $data)) {
                $invitation->stories()->delete();
                foreach ($data['stories'] as $index => $story) {
                    $invitation->stories()->create($story + ['sort_order' => $index]);
                }
            }
            if ($tab === 'galeri-foto' && array_key_exists('gallery', $data)) {
                $invitation->galleries()->delete();
                foreach ($data['gallery'] as $index => $photo) {
                    $invitation->galleries()->create($photo + ['sort_order' => $index]);
                }
            }
            if ($tab === 'musik' && array_key_exists('music', $data)) {
                $invitation->music()->delete();
                foreach ($data['music'] as $music) {
                    $invitation->music()->create($music);
                }
            }
            if (in_array($tab, ['amplop-digital', 'daftar-rekening'], true) && array_key_exists('gift_accounts', $data)) {
                $invitation->giftAccounts()->delete();
                foreach ($data['gift_accounts'] as $giftAccount) {
                    $invitation->giftAccounts()->create($giftAccount);
                }
            }

            foreach (['title', 'slug', 'event_type', 'guest_name'] as $field) {
                if (array_key_exists($field, $data)) {
                    $invitation->{$field} = $data[$field];
                }
            }
            $invitation->save();
        });

        Cache::forget('invitation.public.'.$invitation->slug);

        return response()->json(['saved' => true, 'status' => 'Tersimpan']);
    }

    public function publish(Invitation $invitation): RedirectResponse
    {
        Gate::authorize('publish', $invitation);
        $invitation->update(['status' => InvitationStatus::Published, 'published_at' => now()]);
        Cache::forget('invitation.public.'.$invitation->slug);

        return back()->with('success', 'Undangan berhasil dipublikasikan.');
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
