<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class InvitationTabRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $tab = (string) $this->route('tab');
        $invitation = $this->route('invitation');

        $base = [
            'title' => ['sometimes', 'string', 'max:150'],
            'slug' => ['sometimes', 'string', 'max:150', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('invitations', 'slug')->ignore($invitation)],
            'event_type' => ['sometimes', 'string', 'max:50'],
            'guest_name' => ['sometimes', 'string', 'max:150'],
        ];

        return match ($tab) {
            'data-utama' => $base,
            'seo-url' => [
                'slug' => $base['slug'],
                'seo_title' => ['sometimes', 'string', 'max:150'],
                'seo_description' => ['sometimes', 'string', 'max:300'],
            ],
            'lokasi' => [
                'events' => ['sometimes', 'array', 'max:20'],
                'events.*.name' => ['required_with:events', 'string', 'max:150'],
                'events.*.venue_name' => ['nullable', 'string', 'max:150'],
                'events.*.address' => ['nullable', 'string', 'max:500'],
                'events.*.maps_url' => ['nullable', 'url', 'max:500'],
            ],
            'galeri-foto' => [
                'gallery' => ['sometimes', 'array', 'max:50'],
                'gallery.*.caption' => ['nullable', 'string', 'max:150'],
                'gallery.*.path' => ['nullable', 'string', 'max:255'],
            ],
            default => ['data' => ['sometimes', 'array']],
        };
    }
}
