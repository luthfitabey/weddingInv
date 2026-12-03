<?php

namespace App\Http\Requests;

use App\Models\Invitation;
use App\Models\MusicTrack;
use App\Services\TemplateVisualConfigurationService;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class InvitationTabRequest extends FormRequest
{
    public function authorize(): bool
    {
        $invitation = $this->route('invitation');

        return $this->user() !== null
            && $invitation instanceof Invitation
            && Gate::allows('update', $invitation);
    }

    public function rules(): array
    {
        $tab = (string) $this->route('tab');
        $invitation = $this->route('invitation');
        abort_unless($invitation instanceof Invitation, 404);

        $base = [
            'title' => ['sometimes', 'string', 'max:150'],
            'slug' => [
                'sometimes',
                'string',
                'max:150',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('invitations', 'slug')->ignore($invitation),
            ],
            'event_type' => ['sometimes', 'string', 'max:50'],
            'guest_name' => ['sometimes', 'string', 'max:150'],
        ];
        $mediaPath = $this->mediaPathRule($invitation->id);
        $musicPath = $this->musicPathRule($invitation);

        return match ($tab) {
            'data-utama' => $base,
            'profil-pasangan-pengundang' => [
                'couple' => ['required', 'array', 'size:2'],
                'couple.*.name' => ['required', 'string', 'max:150'],
                'couple.*.nickname' => ['required', 'string', 'max:80'],
                'couple.*.parents' => ['nullable', 'string', 'max:300'],
                'couple.*.instagram' => ['nullable', 'string', 'max:255'],
                'couple.*.photo' => ['nullable', 'string', 'max:255', $mediaPath],
            ],
            'foto-utama' => [
                'cover_image' => ['nullable', 'string', 'max:255', $mediaPath],
            ],
            'detail-acara' => [
                'intro_title' => ['nullable', 'string', 'max:150'],
                'message_opening' => ['nullable', 'string', 'max:2000'],
                'schedule_title' => ['nullable', 'string', 'max:150'],
                'message_closing' => ['nullable', 'string', 'max:2000'],
                'additional_information' => ['nullable', 'string', 'max:2000'],
            ],
            'lokasi' => [
                'location_name' => ['nullable', 'string', 'max:150'],
                'address' => ['nullable', 'string', 'max:500'],
                'maps_url' => ['nullable', 'url', 'max:500', $this->httpsUrlRule()],
            ],
            'cerita-perjalanan' => [
                'stories' => ['sometimes', 'array', 'max:30'],
                'stories.*.title' => ['required', 'string', 'max:150'],
                'stories.*.date_label' => ['nullable', 'string', 'max:100'],
                'stories.*.body' => ['required', 'string', 'max:3000'],
                'stories.*.image_path' => ['nullable', 'string', 'max:255', $mediaPath],
            ],
            'galeri-foto' => [
                'gallery' => ['sometimes', 'array', 'max:50'],
                'gallery.*.caption' => ['nullable', 'string', 'max:150'],
                'gallery.*.path' => ['required', 'string', 'max:255', $mediaPath],
            ],
            'musik' => [
                'music' => [
                    'required',
                    'array',
                    function (string $attribute, mixed $value, Closure $fail): void {
                        $source = is_array($value) ? ($value['source_type'] ?? null) : null;
                        if ($source === 'youtube' && blank($value['youtube_url'] ?? null)) {
                            $fail('Masukkan tautan YouTube yang valid.');
                        } elseif (in_array($source, ['upload', 'library'], true) && blank($value['path'] ?? null)) {
                            $fail('Pilih file musik atau unggah file terlebih dahulu.');
                        }
                    },
                ],
                'music.source_type' => ['required', Rule::in(['upload', 'library', 'youtube', 'none'])],
                'music.title' => ['nullable', 'string', 'max:150'],
                'music.path' => ['nullable', 'string', 'max:255', $musicPath],
                'music.youtube_url' => ['nullable', 'string', 'max:500', $this->youtubeUrlRule()],
                'music.autoplay' => ['required', 'boolean'],
            ],
            'susunan-acara' => [
                'events' => ['sometimes', 'array', 'max:20'],
                'events.*.type' => ['required', 'string', 'max:50'],
                'events.*.name' => ['required', 'string', 'max:150'],
                'events.*.starts_at' => ['nullable', 'date'],
                'events.*.venue_name' => ['nullable', 'string', 'max:150'],
                'events.*.address' => ['nullable', 'string', 'max:500'],
                'events.*.maps_url' => ['nullable', 'url', 'max:500', $this->httpsUrlRule()],
            ],
            'rsvp' => [
                'rsvp_enabled' => ['required', 'boolean'],
                'rsvp_maybe_enabled' => ['required', 'boolean'],
                'attending_message' => ['nullable', 'string', 'max:500'],
                'not_attending_message' => ['nullable', 'string', 'max:500'],
            ],
            'ucapan' => [
                'wishes_enabled' => ['required', 'boolean'],
                'wishes_intro' => ['nullable', 'string', 'max:500'],
            ],
            'amplop-digital', 'daftar-rekening' => [
                'gift_enabled' => ['required', 'boolean'],
                'gift_accounts' => ['sometimes', 'array', 'max:20'],
                'gift_accounts.*.type' => ['required', Rule::in(['bank', 'qris'])],
                'gift_accounts.*.provider_name' => ['required', 'string', 'max:100'],
                'gift_accounts.*.account_number' => ['required', 'string', 'max:100'],
                'gift_accounts.*.account_name' => ['required', 'string', 'max:150'],
                'gift_accounts.*.qris_path' => ['nullable', 'string', 'max:255', $mediaPath],
            ],
            'pengaturan-tampilan' => [
                'theme' => [
                    'required',
                    'array',
                    function (string $attribute, mixed $value, Closure $fail) use ($invitation): void {
                        if (! is_array($value)) {
                            return;
                        }

                        try {
                            $visualConfigurations = app(TemplateVisualConfigurationService::class);
                            $configuration = $visualConfigurations->configurationForInvitation($invitation);
                            $visualConfigurations->validateUserSubmission($invitation, $value, $configuration);
                        } catch (ValidationException $exception) {
                            foreach ($exception->errors() as $messages) {
                                foreach ($messages as $message) {
                                    $fail($message);
                                }
                            }
                        }
                    },
                ],
            ],
            'seo-url' => [
                'slug' => $base['slug'],
                'seo_title' => ['nullable', 'string', 'max:150'],
                'seo_description' => ['nullable', 'string', 'max:300'],
            ],
            'quote' => [
                'quote' => ['nullable', 'string', 'max:1000'],
                'quote_author' => ['nullable', 'string', 'max:150'],
            ],
            'streaming' => [
                'streaming_url' => ['nullable', 'url', 'max:500', $this->httpsUrlRule()],
                'streaming_label' => ['nullable', 'string', 'max:100'],
            ],
            'custom-fields' => $this->dynamicComponentRules($invitation),
            default => [],
        };
    }

    private function dynamicComponentRules(Invitation $invitation): array
    {
        $version = $invitation->templateVersion;
        abort_unless($version, 404);
        $components = $version->components ?? [];
        $editable = array_values(array_filter(
            $components,
            fn (array $component): bool => ($component['active'] ?? false) && ($component['editable'] ?? false)
        ));
        $editableKeys = array_column($editable, 'key');
        $rules = [
            'custom_fields' => $editableKeys === []
                ? ['sometimes', 'array']
                : ['required', 'array:'.implode(',', $editableKeys)],
        ];

        foreach ($components as $component) {
            $key = $component['key'];
            $attribute = 'custom_fields.'.$key;
            if (! ($component['active'] ?? false) || ! ($component['editable'] ?? false)) {
                $rules[$attribute] = ['prohibited'];

                continue;
            }

            $fieldRules = [($component['required'] ?? false) ? 'required' : 'nullable'];
            $maxLength = min(10000, max(1, (int) ($component['max_length'] ?? 2000)));
            switch ($component['type']) {
                case 'rsvp':
                    $fieldRules[] = 'boolean';
                    break;
                case 'date':
                case 'countdown':
                    $fieldRules[] = 'date_format:Y-m-d';
                    break;
                case 'time':
                    $fieldRules[] = 'date_format:H:i';
                    break;
                case 'datetime':
                    $fieldRules[] = 'date';
                    break;
                case 'google_maps':
                case 'video':
                    $fieldRules[] = 'url';
                    $fieldRules[] = 'max:'.$maxLength;
                    $fieldRules[] = $this->httpsUrlRule();
                    break;
                case 'image':
                    $fieldRules[] = 'string';
                    $fieldRules[] = 'max:255';
                    $fieldRules[] = $this->mediaPathRule($invitation->id);
                    break;
                case 'gallery':
                    $fieldRules = [($component['required'] ?? false) ? 'required' : 'nullable', 'array', 'max:50'];
                    $rules[$attribute.'.*'] = ['required', 'string', 'max:255', $this->mediaPathRule($invitation->id)];
                    break;
                case 'music_library':
                    $fieldRules[] = 'string';
                    $fieldRules[] = 'max:255';
                    $fieldRules[] = function (string $field, mixed $value, Closure $fail) use ($invitation, $key): void {
                        if (! is_string($value) || $value === '') {
                            return;
                        }
                        $track = MusicTrack::query()->where('audio_path', $value)->first();
                        $saved = $invitation->contents()->where('tab', 'custom-fields')->first();
                        $savedPath = $saved?->data['custom_fields'][$key] ?? null;
                        if ((! $track || (! $track->is_active && $savedPath !== $value))
                            || ! Storage::disk('public')->exists($value)) {
                            $fail('Pilih musik yang aktif dari Music Library.');
                        }
                    };
                    break;
                default:
                    $fieldRules[] = 'string';
                    $fieldRules[] = 'max:'.$maxLength;
                    if (isset($component['min']) && $component['min'] > 0) {
                        $fieldRules[] = 'min:'.$component['min'];
                    }
                    break;
            }

            $rules[$attribute] = $fieldRules;
        }

        return $rules;
    }

    private function mediaPathRule(int $invitationId): Closure
    {
        return static function (string $attribute, mixed $value, Closure $fail) use ($invitationId): void {
            $pattern = '/\Ainvitations\/'.preg_quote((string) $invitationId, '/').'\/media\/[A-Za-z0-9][A-Za-z0-9._-]{0,255}\z/D';
            if ($value !== null && $value !== '' && (! is_string($value) || ! preg_match($pattern, $value) || str_contains($value, '..'))) {
                $fail('Pilih file yang diunggah untuk undangan ini.');
            }
        };
    }

    private function httpsUrlRule(): Closure
    {
        return static function (string $attribute, mixed $value, Closure $fail): void {
            if (is_string($value) && $value !== '' && ! str_starts_with(strtolower($value), 'https://')) {
                $fail('URL harus menggunakan HTTPS.');
            }
        };
    }

    private function musicPathRule(Invitation $invitation): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($invitation): void {
            $source = $this->input('music.source_type');
            if (in_array($source, ['youtube', 'none'], true)) {
                return;
            }

            if (! is_string($value) || $value === '') {
                $fail('Pilih audio yang diunggah atau musik yang aktif.');

                return;
            }

            $track = MusicTrack::query()->where('audio_path', $value)->first();
            if ($track) {
                if ($source !== 'library'
                    || (! $track->is_active && ! $invitation->music()->where('music_track_id', $track->id)->exists())) {
                    $fail('Pilih musik yang aktif atau musik yang sudah terpasang pada undangan ini.');
                }

                return;
            }

            if (! is_string($value)
                || ! preg_match('/\Ainvitations\/([0-9]+)\/media\/[A-Za-z0-9][A-Za-z0-9._-]{0,255}\z/D', $value, $matches)
                || str_contains($value, '..')
                || ! in_array(strtolower(pathinfo($value, PATHINFO_EXTENSION)), ['mp3', 'mpga', 'ogg', 'oga', 'wav', 'wave'], true)
                || ! Storage::disk('public')->exists($value)) {
                $fail('Pilih audio yang diunggah untuk undangan Anda.');

                return;
            }

            $sourceInvitationId = (int) $matches[1];
            $isOwnedInvitation = Invitation::query()
                ->whereKey($sourceInvitationId)
                ->where('user_id', $invitation->user_id)
                ->exists();
            if (! $isOwnedInvitation || ($source === 'upload' && $sourceInvitationId !== $invitation->id)) {
                $fail('Pilih audio dari perpustakaan musik milik Anda.');
            }
        };
    }

    private function youtubeUrlRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if ($this->input('music.source_type') !== 'youtube' && blank($value)) {
                return;
            }

            if ($this->input('music.source_type') !== 'youtube') {
                return;
            }

            $parts = is_string($value) ? parse_url($value) : false;
            if (! is_array($parts)
                || strtolower($parts['scheme'] ?? '') !== 'https'
                || ! in_array(strtolower($parts['host'] ?? ''), [
                    'youtu.be', 'www.youtu.be', 'youtube.com', 'www.youtube.com',
                    'm.youtube.com', 'music.youtube.com',
                ], true)
                || filter_var($value, FILTER_VALIDATE_URL) === false
                || ! $this->hasValidYoutubeVideoId($parts)) {
                $fail('Gunakan tautan video YouTube yang valid dan menggunakan HTTPS.');
            }
        };
    }

    private function hasValidYoutubeVideoId(array $parts): bool
    {
        $host = strtolower($parts['host'] ?? '');
        $path = trim($parts['path'] ?? '', '/');
        if (in_array($host, ['youtu.be', 'www.youtu.be'], true)) {
            $videoId = explode('/', $path)[0] ?? null;
        } elseif (($parts['path'] ?? '') === '/watch') {
            parse_str($parts['query'] ?? '', $query);
            $videoId = $query['v'] ?? null;
        } elseif (str_starts_with($path, 'embed/')) {
            $videoId = substr($path, 6);
        } elseif (str_starts_with($path, 'shorts/')) {
            $videoId = substr($path, 7);
        } else {
            $videoId = null;
        }

        return is_string($videoId) && preg_match('/^[A-Za-z0-9_-]{11}$/', $videoId) === 1;
    }
}
