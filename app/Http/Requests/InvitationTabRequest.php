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
                'events.*.type' => ['sometimes', 'string', 'max:50'],
                'events.*.name' => ['required_with:events', 'string', 'max:150'],
                'events.*.starts_at' => ['nullable', 'date'],
                'events.*.venue_name' => ['nullable', 'string', 'max:150'],
                'events.*.address' => ['nullable', 'string', 'max:500'],
                'events.*.maps_url' => ['nullable', 'url', 'max:500'],
            ],
            'susunan-acara' => [
                'events' => ['sometimes', 'array', 'max:20'],
                'events.*.type' => ['sometimes', 'string', 'max:50'],
                'events.*.name' => ['required_with:events', 'string', 'max:150'],
                'events.*.starts_at' => ['nullable', 'date'],
                'events.*.venue_name' => ['nullable', 'string', 'max:150'],
                'events.*.address' => ['nullable', 'string', 'max:500'],
                'events.*.maps_url' => ['nullable', 'url', 'max:500'],
            ],
            'cerita-perjalanan' => [
                'stories' => ['sometimes', 'array', 'max:30'],
                'stories.*.title' => ['required_with:stories', 'string', 'max:150'],
                'stories.*.date_label' => ['nullable', 'string', 'max:100'],
                'stories.*.body' => ['required_with:stories', 'string', 'max:3000'],
                'stories.*.image_path' => ['nullable', 'string', 'max:255'],
            ],
            'galeri-foto' => [
                'gallery' => ['sometimes', 'array', 'max:50'],
                'gallery.*.caption' => ['nullable', 'string', 'max:150'],
                'gallery.*.path' => ['required_with:gallery', 'string', 'max:255'],
            ],
            'musik' => [
                'music' => ['sometimes', 'array', 'max:1'],
                'music.*.title' => ['nullable', 'string', 'max:150'],
                'music.*.path' => ['required_with:music', 'string', 'max:255'],
                'music.*.autoplay' => ['sometimes', 'boolean'],
            ],
            'amplop-digital', 'daftar-rekening' => [
                'gift_accounts' => ['sometimes', 'array', 'max:20'],
                'gift_accounts.*.type' => ['required_with:gift_accounts', Rule::in(['bank', 'qris'])],
                'gift_accounts.*.provider_name' => ['required_with:gift_accounts', 'string', 'max:100'],
                'gift_accounts.*.account_number' => ['required_with:gift_accounts', 'string', 'max:100'],
                'gift_accounts.*.account_name' => ['required_with:gift_accounts', 'string', 'max:150'],
                'gift_accounts.*.qris_path' => ['nullable', 'string', 'max:255'],
            ],
            default => ['data' => ['sometimes', 'array']],
        };
    }
}
