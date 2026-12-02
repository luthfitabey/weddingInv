<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class MusicTrackRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('music.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'artist' => ['required', 'string', 'max:150'],
            'category' => ['required', 'string', 'max:100'],
            'audio' => [
                $this->route('track') ? 'sometimes' : 'required',
                'file',
                'mimetypes:audio/mpeg,audio/ogg,audio/wav,audio/x-wav,audio/wave',
                'mimes:mp3,ogg,wav',
                'extensions:mp3,ogg,wav',
                'max:20480',
            ],
            'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp', 'max:2048'],
            'duration_seconds' => ['nullable', 'integer', 'min:1', 'max:86400'],
            'description' => ['nullable', 'string', 'max:2000'],
            'license_name' => ['required', 'string', 'max:255'],
            'license_url' => ['nullable', 'url', 'max:500'],
            'rights_confirmed' => ['required', 'accepted'],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['required', 'integer', 'min:0'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['is_active' => $this->boolean('is_active')]);
    }
}
