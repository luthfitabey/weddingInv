<?php

namespace App\Http\Controllers;

use App\Enums\InvitationStatus;
use App\Models\Invitation;
use App\Models\InvitationContent;
use App\Models\InvitationGuest;
use App\Services\DynamicTemplateRenderer;
use App\Services\InvitationRenderer;
use App\Services\TemplateVisualConfigurationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class PublicInvitationController extends Controller
{
    public function show(
        Request $request,
        string $slug,
        InvitationRenderer $renderer,
        DynamicTemplateRenderer $dynamicRenderer,
        TemplateVisualConfigurationService $visualConfigurations
    ): View {
        $invitation = Invitation::query()
            ->with(['template', 'templateVersion', 'contents', 'events', 'stories', 'galleries', 'music', 'giftAccounts'])
            ->where('slug', $slug)
            ->where('status', InvitationStatus::Published)
            ->firstOrFail();

        return $this->renderInvitation($request, $invitation, $renderer, $dynamicRenderer, $visualConfigurations);
    }

    public function preview(
        Request $request,
        Invitation $invitation,
        InvitationRenderer $renderer,
        DynamicTemplateRenderer $dynamicRenderer,
        TemplateVisualConfigurationService $visualConfigurations
    ): View {
        Gate::authorize('view', $invitation);

        return $this->renderInvitation($request, $invitation, $renderer, $dynamicRenderer, $visualConfigurations, true);
    }

    private function renderInvitation(
        Request $request,
        Invitation $invitation,
        InvitationRenderer $renderer,
        DynamicTemplateRenderer $dynamicRenderer,
        TemplateVisualConfigurationService $visualConfigurations,
        bool $previewMode = false
    ): View {
        $invitation->loadMissing(['template', 'templateVersion', 'contents', 'events', 'stories', 'galleries', 'music', 'giftAccounts']);
        $guest = $this->resolveGuest($invitation, $request->query('guest'));

        if ($guest) {
            $guest->forceFill([
                'visit_count' => $guest->visit_count + 1,
                'last_visited_at' => now(),
            ])->save();
        }

        $contents = $invitation->contents->keyBy('tab');
        $main = $this->contentData($contents->get('data-utama'));
        $seo = $this->contentData($contents->get('seo-url'));
        $location = $this->contentData($contents->get('lokasi'));
        $details = $this->contentData($contents->get('detail-acara'));
        $rsvpSettings = $this->contentData($contents->get('rsvp'));
        $wishSettings = $this->contentData($contents->get('ucapan'));
        $giftSettings = $this->contentData($contents->get('amplop-digital'));
        $quote = $this->contentData($contents->get('quote'));
        $musicSettings = $this->contentData($contents->get('musik'))['music'] ?? [];
        $streaming = $this->contentData($contents->get('streaming'));
        $streaming['streaming_url'] = $this->safeHttpsUrl($streaming['streaming_url'] ?? null);
        $cover = $this->contentData($contents->get('foto-utama'));
        $theme = $this->contentData($contents->get('pengaturan-tampilan'));
        $music = $this->renderMusic($invitation, is_array($musicSettings) ? $musicSettings : []);
        $events = $invitation->events->map(fn ($event) => [
            'type' => $event->type,
            'name' => $event->name,
            'starts_at' => $event->starts_at
                ? $event->starts_at->format('d F Y, H.i').' WIB'
                : 'Tanggal dan waktu akan diumumkan',
            'starts_at_iso' => $event->starts_at?->toIso8601String(),
            'venue_name' => $event->venue_name ?: ($location['location_name'] ?? null),
            'address' => $event->address ?: ($location['address'] ?? null),
            'maps_url' => $this->safeHttpsUrl($event->maps_url)
                ?? $this->safeHttpsUrl($location['maps_url'] ?? null),
        ]);

        $profile = $this->contentData($contents->get('profil-pasangan-pengundang'));
        $couple = $profile['couple'] ?? [
            ['name' => 'Nama Mempelai Pria', 'nickname' => 'Mempelai Pria', 'parents' => 'Putra dari kedua orang tua', 'photo' => null, 'instagram' => '@mempelai-pria'],
            ['name' => 'Nama Mempelai Wanita', 'nickname' => 'Mempelai Wanita', 'parents' => 'Putri dari kedua orang tua', 'photo' => null, 'instagram' => '@mempelai-wanita'],
        ];
        $couple = collect(is_array($couple) ? $couple : [])->map(fn ($person) => is_array($person) ? array_merge([
            'name' => '',
            'nickname' => '',
            'parents' => '',
            'instagram' => null,
            'photo' => null,
        ], $person, [
            'photo' => ! empty($person['photo']) ? Storage::disk('public')->url($person['photo']) : null,
        ]) : [])->all();

        $renderData = [
            'title' => $main['title'] ?? $invitation->title,
            'slug' => $invitation->slug,
            'event_type' => $invitation->event_type,
            'guest_name' => $guest?->name ?: $request->query('to', $invitation->guest_name),
            'guest_token' => $guest?->token,
            'guest_rsvp' => [
                'status' => $guest?->rsvp_status ?? 'pending',
                'name' => $guest?->rsvp_name ?? $guest?->name ?? '',
                'attendee_count' => $guest?->attendee_count ?? 1,
                'message' => $guest?->rsvp_message,
            ],
            'couple' => $couple,
            'cover_image' => ! empty($cover['cover_image'])
                ? Storage::disk('public')->url($cover['cover_image'])
                : null,
            'details' => $details,
            'location' => [
                'location_name' => $location['location_name'] ?? null,
                'address' => $location['address'] ?? null,
                'maps_url' => $this->safeHttpsUrl($location['maps_url'] ?? null),
            ],
            'events' => $events->all(),
            'stories' => $invitation->stories->map(fn ($story) => [
                'title' => $story->title,
                'date_label' => $story->date_label,
                'body' => $story->body,
                'image' => $story->image_path ? Storage::disk('public')->url($story->image_path) : null,
            ])->all(),
            'gallery' => $invitation->galleries->map(fn ($photo) => [
                'path' => Storage::disk('public')->url($photo->path),
                'caption' => $photo->caption,
            ])->all(),
            'music' => $music,
            'rsvp_enabled' => $invitation->rsvp_enabled,
            'rsvp_maybe_enabled' => $invitation->rsvp_maybe_enabled,
            'rsvp_messages' => $rsvpSettings,
            'wishes_enabled' => $invitation->wishes_enabled,
            'wishes_intro' => $wishSettings['wishes_intro'] ?? null,
            'wishes' => $invitation->wishes()
                ->where('status', 'approved')
                ->latest()
                ->limit(50)
                ->get()
                ->map(fn ($wish) => [
                    'name' => $wish->sender_name,
                    'message' => $wish->message,
                    'created_at' => $wish->created_at->format('d M Y H:i'),
                ])->all(),
            'gift_accounts' => $invitation->giftAccounts->map(fn ($gift) => [
                'type' => $gift->type,
                'provider_name' => $gift->provider_name,
                'account_number' => $gift->account_number,
                'account_name' => $gift->account_name,
                'qris_path' => $gift->qris_path ? Storage::disk('public')->url($gift->qris_path) : null,
            ])->all(),
            'gift_enabled' => (bool) ($giftSettings['gift_enabled'] ?? true),
            'quote' => $quote,
            'streaming' => $streaming,
            'theme' => $theme['theme'] ?? [],
            'visual_config' => $visualConfigurations->configurationForInvitation($invitation),
            'preview_mode' => $previewMode,
            'seo' => [
                'title' => $seo['seo_title'] ?? $invitation->title,
                'description' => $seo['seo_description'] ?? "Undangan digital Elea's Invitation.",
                'og_image' => null,
            ],
        ];

        if ($invitation->template_version_id) {
            $customFieldData = $this->contentData($contents->get('custom-fields'));
            abort_unless($invitation->templateVersion, 500, 'Versi template untuk undangan ini tidak ditemukan.');

            return $dynamicRenderer->render(
                $invitation->templateVersion,
                $renderData,
                is_array($customFieldData['custom_fields'] ?? null) ? $customFieldData['custom_fields'] : [],
                $invitation->id
            );
        }

        return $renderer->render((string) $invitation->template->registry_key, $renderData);
    }

    private function resolveGuest(Invitation $invitation, mixed $token): ?InvitationGuest
    {
        if (! is_string($token) || $token === '') {
            return null;
        }

        $guest = $invitation->guests()->where('token', $token)->first();

        if ($guest) {
            return $guest;
        }

        return null;
    }

    private function safeHttpsUrl(mixed $url): ?string
    {
        $parts = is_string($url) ? parse_url($url) : false;
        if (! is_array($parts)
            || strtolower($parts['scheme'] ?? '') !== 'https'
            || empty($parts['host'])
            || filter_var($url, FILTER_VALIDATE_URL) === false) {
            return null;
        }

        return $url;
    }

    private function contentData(?InvitationContent $content): array
    {
        return is_array($content?->data) ? $content->data : [];
    }

    private function renderMusic(Invitation $invitation, array $settings): array
    {
        if (($settings['source_type'] ?? null) === 'none') {
            return [
                'title' => null,
                'path' => null,
                'autoplay' => false,
                'youtube_embed_url' => null,
            ];
        }

        if (($settings['source_type'] ?? null) === 'youtube') {
            $videoId = $this->youtubeVideoId($settings['youtube_url'] ?? null);

            return [
                'title' => $settings['title'] ?? null,
                'path' => null,
                'autoplay' => (bool) ($settings['autoplay'] ?? false),
                'youtube_embed_url' => $videoId
                    ? 'https://www.youtube-nocookie.com/embed/'.$videoId.'?playsinline=1&rel=0'
                    : null,
            ];
        }

        $music = $invitation->music->first();

        return [
            'title' => $music?->title,
            'path' => $music?->path ? Storage::disk('public')->url($music->path) : null,
            'autoplay' => (bool) $music?->autoplay,
            'youtube_embed_url' => null,
        ];
    }

    private function youtubeVideoId(mixed $url): ?string
    {
        if (! is_string($url)) {
            return null;
        }

        $parts = parse_url($url);
        if (! is_array($parts) || strtolower($parts['scheme'] ?? '') !== 'https') {
            return null;
        }

        $host = strtolower($parts['host'] ?? '');
        $path = trim($parts['path'] ?? '', '/');
        $videoId = match ($host) {
            'youtu.be', 'www.youtu.be' => explode('/', $path)[0] ?? null,
            'youtube.com', 'www.youtube.com', 'm.youtube.com', 'music.youtube.com' => match (true) {
                ($parts['path'] ?? '') === '/watch' => $this->queryParameter($parts['query'] ?? '', 'v'),
                str_starts_with($path, 'embed/') => substr($path, 6),
                str_starts_with($path, 'shorts/') => substr($path, 7),
                default => null,
            },
            default => null,
        };

        return is_string($videoId) && preg_match('/^[A-Za-z0-9_-]{11}$/', $videoId)
            ? $videoId
            : null;
    }

    private function queryParameter(string $query, string $key): ?string
    {
        parse_str($query, $parameters);

        return is_string($parameters[$key] ?? null) ? $parameters[$key] : null;
    }
}
