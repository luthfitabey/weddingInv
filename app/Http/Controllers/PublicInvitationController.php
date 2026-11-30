<?php

namespace App\Http\Controllers;

use App\Enums\InvitationStatus;
use App\Models\Invitation;
use App\Models\InvitationGuest;
use App\Services\InvitationRenderer;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicInvitationController extends Controller
{
    public function show(Request $request, string $slug, InvitationRenderer $renderer): View
    {
        $invitation = Invitation::query()
            ->with(['template', 'contents', 'events', 'stories', 'galleries', 'music', 'giftAccounts'])
            ->where('slug', $slug)
            ->where('status', InvitationStatus::Published)
            ->firstOrFail();

        $guest = $this->resolveGuest($invitation, $request->query('guest'));

        if ($guest) {
            $guest->forceFill([
                'visit_count' => $guest->visit_count + 1,
                'last_visited_at' => now(),
            ])->save();
        }

        $contents = $invitation->contents->keyBy('tab');
        $main = $contents->get('data-utama')?->data ?? [];
        $seo = $contents->get('seo-url')?->data ?? [];
        $events = $invitation->events->map(fn ($event) => [
            'type' => $event->type,
            'name' => $event->name,
            'starts_at' => $event->starts_at?->format('d F Y, H.i').' WIB',
            'venue_name' => $event->venue_name,
            'address' => $event->address,
            'maps_url' => $event->maps_url,
        ]);

        if ($events->isEmpty()) {
            $events = collect([[
                'type' => 'Akad',
                'name' => 'Akad Nikah',
                'starts_at' => '12 Desember 2026, 08.00 WIB',
                'venue_name' => 'Lokasi Acara',
                'address' => 'Alamat acara akan ditampilkan di sini',
                'maps_url' => '#',
            ]]);
        }

        return $renderer->render($invitation->template->registry_key, [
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
            'couple' => $contents->get('profil-pasangan-pengundang')?->data['couple'] ?? [
                ['name' => 'Nama Mempelai Pria', 'nickname' => 'Mempelai Pria', 'parents' => 'Putra dari kedua orang tua', 'photo' => null, 'instagram' => '@mempelai-pria'],
                ['name' => 'Nama Mempelai Wanita', 'nickname' => 'Mempelai Wanita', 'parents' => 'Putri dari kedua orang tua', 'photo' => null, 'instagram' => '@mempelai-wanita'],
            ],
            'events' => $events->all(),
            'stories' => $invitation->stories->map(fn ($story) => [
                'title' => $story->title,
                'date_label' => $story->date_label,
                'body' => $story->body,
                'image' => $story->image_path,
            ])->all(),
            'gallery' => $invitation->galleries->map(fn ($photo) => [
                'path' => $photo->path,
                'caption' => $photo->caption,
            ])->all(),
            'music' => $invitation->music->map(fn ($music) => [
                'title' => $music->title,
                'path' => $music->path,
                'autoplay' => $music->autoplay,
            ])->first() ?? ['title' => null, 'path' => null, 'autoplay' => false],
            'rsvp_enabled' => $invitation->rsvp_enabled,
            'rsvp_maybe_enabled' => $invitation->rsvp_maybe_enabled,
            'wishes_enabled' => $invitation->wishes_enabled,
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
                'qris_path' => $gift->qris_path,
            ])->all(),
            'theme' => $contents->get('pengaturan-tampilan')?->data['theme'] ?? [],
            'seo' => [
                'title' => $seo['seo_title'] ?? $invitation->title,
                'description' => $seo['seo_description'] ?? "Undangan digital Elea's Invitation.",
                'og_image' => null,
            ],
        ]);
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
}
