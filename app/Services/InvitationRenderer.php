<?php

namespace App\Services;

use App\Support\TemplateRegistry;
use Illuminate\Contracts\View\View;
use InvalidArgumentException;

class InvitationRenderer
{
    public function __construct(private readonly TemplateRegistry $registry) {}

    public function render(string $registryKey, array $invitation): View
    {
        $definition = $this->registry->get($registryKey);
        $invitation = $this->normalizeInvitation($invitation, $definition['theme']);

        return view($definition['view'], ['invitation' => $invitation]);
    }

    private function normalizeInvitation(array $invitation, array $defaultTheme): array
    {
        $invitation['theme'] = array_merge($defaultTheme, $invitation['theme'] ?? []);
        $invitation['guest_name'] = $invitation['guest_name'] ?? 'Nama Tamu';
        $invitation['title'] = $invitation['title'] ?? 'Undangan Pernikahan';
        $invitation['slug'] = $invitation['slug'] ?? 'undangan';
        $invitation['event_type'] = $invitation['event_type'] ?? 'Wedding';
        $invitation['couple'] = $invitation['couple'] ?? [];
        $invitation['events'] = $invitation['events'] ?? [];
        $invitation['stories'] = $invitation['stories'] ?? [];
        $invitation['gallery'] = $invitation['gallery'] ?? [];
        $invitation['music'] = $invitation['music'] ?? ['title' => null, 'path' => null, 'autoplay' => false];
        $invitation['rsvp_enabled'] = (bool) ($invitation['rsvp_enabled'] ?? true);
        $invitation['rsvp_maybe_enabled'] = (bool) ($invitation['rsvp_maybe_enabled'] ?? false);
        $invitation['wishes_enabled'] = (bool) ($invitation['wishes_enabled'] ?? true);
        $invitation['guest_token'] = $invitation['guest_token'] ?? null;
        $invitation['guest_rsvp'] = array_merge([
            'status' => 'pending',
            'name' => $invitation['guest_name'],
            'attendee_count' => 1,
            'message' => null,
        ], $invitation['guest_rsvp'] ?? []);
        $invitation['wishes'] = $invitation['wishes'] ?? [];
        $invitation['gift_accounts'] = $invitation['gift_accounts'] ?? [];
        $invitation['seo'] = array_merge([
            'title' => $invitation['title'],
            'description' => "Undangan digital Elea's Invitation.",
            'og_image' => null,
        ], $invitation['seo'] ?? []);

        return $invitation;
    }

    public function assertRegistered(string $registryKey): void
    {
        if (! $this->registry->isRegistered($registryKey)) {
            throw new InvalidArgumentException("Template registry key tidak terdaftar: {$registryKey}");
        }
    }
}
