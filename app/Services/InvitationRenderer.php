<?php

namespace App\Services;

use App\Support\TemplateRegistry;
use Illuminate\Contracts\View\View;
use InvalidArgumentException;

class InvitationRenderer
{
    public function __construct(
        private readonly TemplateRegistry $registry,
        private readonly TemplateVisualConfigurationService $visualConfigurations
    ) {}

    public function render(string $registryKey, array $invitation): View
    {
        $definition = $this->registry->get($registryKey);
        $visualSchema = is_array($invitation['visual_config'] ?? null)
            ? $this->visualConfigurations->validateDefinition($invitation['visual_config'])
            : $this->visualConfigurations->configurationForRegistry($registryKey);
        $invitation['visual_config'] = $visualSchema;
        $invitation = $this->normalizeInvitation($invitation, $definition['theme'], $visualSchema);

        return view($definition['view'], ['invitation' => $invitation]);
    }

    private function normalizeInvitation(array $invitation, array $defaultTheme, array $visualSchema): array
    {
        $theme = is_array($invitation['theme'] ?? null) ? $invitation['theme'] : [];
        $theme = array_merge($defaultTheme, $theme);
        $visualValues = $this->visualConfigurations->renderValues($theme, $visualSchema);
        $invitation['theme'] = $visualValues;
        $invitation['sections'] = $visualValues['sections'];
        $invitation['guest_name'] = $invitation['guest_name'] ?? 'Nama Tamu';
        $invitation['title'] = $invitation['title'] ?? 'Undangan Pernikahan';
        $invitation['slug'] = $invitation['slug'] ?? 'undangan';
        $invitation['event_type'] = $invitation['event_type'] ?? 'Wedding';
        $invitation['couple'] = is_array($invitation['couple'] ?? null) ? $invitation['couple'] : [];
        $invitation['events'] = is_array($invitation['events'] ?? null) ? $invitation['events'] : [];
        $invitation['stories'] = is_array($invitation['stories'] ?? null) ? $invitation['stories'] : [];
        $invitation['gallery'] = is_array($invitation['gallery'] ?? null) ? $invitation['gallery'] : [];
        $invitation['music'] = is_array($invitation['music'] ?? null)
            ? $invitation['music']
            : ['title' => null, 'path' => null, 'autoplay' => false];
        $invitation['preview_mode'] = (bool) ($invitation['preview_mode'] ?? false);
        $invitation['details'] = is_array($invitation['details'] ?? null) ? $invitation['details'] : [];
        $invitation['location'] = is_array($invitation['location'] ?? null) ? $invitation['location'] : [];
        $invitation['quote'] = is_array($invitation['quote'] ?? null) ? $invitation['quote'] : [];
        $invitation['streaming'] = is_array($invitation['streaming'] ?? null) ? $invitation['streaming'] : [];
        $invitation['gift_enabled'] = (bool) ($invitation['gift_enabled'] ?? true);
        $invitation['cover_image'] = $invitation['cover_image'] ?? null;
        $invitation['rsvp_enabled'] = (bool) ($invitation['rsvp_enabled'] ?? true);
        $invitation['rsvp_maybe_enabled'] = (bool) ($invitation['rsvp_maybe_enabled'] ?? false);
        $invitation['rsvp_messages'] = is_array($invitation['rsvp_messages'] ?? null) ? $invitation['rsvp_messages'] : [];
        $invitation['wishes_enabled'] = (bool) ($invitation['wishes_enabled'] ?? true);
        $invitation['wishes_intro'] = $invitation['wishes_intro'] ?? null;
        $invitation['guest_token'] = $invitation['guest_token'] ?? null;
        $invitation['guest_rsvp'] = array_merge([
            'status' => 'pending',
            'name' => $invitation['guest_name'],
            'attendee_count' => 1,
            'message' => null,
        ], $invitation['guest_rsvp'] ?? []);
        $invitation['wishes'] = is_array($invitation['wishes'] ?? null) ? $invitation['wishes'] : [];
        $invitation['gift_accounts'] = is_array($invitation['gift_accounts'] ?? null) ? $invitation['gift_accounts'] : [];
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
