<?php

namespace App\Services;

use App\Models\Template;
use App\Models\TemplateVersion;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class DynamicTemplateService
{
    public const COMPONENT_TYPES = [
        'text', 'textarea', 'rich_text', 'image', 'gallery', 'date', 'time',
        'datetime', 'location', 'google_maps', 'countdown', 'love_story',
        'rsvp', 'guest_wishes', 'bank_account', 'gift', 'music_library', 'video',
    ];

    private const SAFE_TAGS = [
        'a', 'article', 'b', 'blockquote', 'br', 'div', 'em', 'figcaption',
        'figure', 'footer', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'header',
        'hr', 'i', 'img', 'li', 'main', 'ol', 'p', 'section', 'small',
        'span', 'strong', 'style', 'time', 'ul',
    ];

    public function inspectSource(string $source): array
    {
        if ($source === '' || strlen($source) > 524288 || ! mb_check_encoding($source, 'UTF-8')) {
            throw ValidationException::withMessages([
                'source_blade' => 'File template harus berisi UTF-8 dan berukuran maksimal 512 KB.',
            ]);
        }

        if (preg_match('/<\?(?:php|=)?|\?>|\{!!|{{|@\w+/i', $source)
            || preg_match('/<\s*(?:script|iframe|object|embed|form|input|button|link|base)\b/i', $source)
            || preg_match('/\bon[a-z]+\s*=|javascript\s*:/i', $source)) {
            throw ValidationException::withMessages([
                'source_blade' => 'Source hanya boleh berisi markup statis dan deklarasi komponen. PHP, directive Blade, script, form, dan event handler tidak diizinkan.',
            ]);
        }

        preg_match_all('/<x-invitation-field\b([^>]*)\/\s*>/i', $source, $matches);
        $withoutFields = preg_replace('/<x-invitation-field\b[^>]*\/\s*>/i', '', $source);
        if (preg_match('/<\s*\/?\s*x-[a-z]/i', (string) $withoutFields)) {
            throw ValidationException::withMessages([
                'source_blade' => 'Hanya komponen <x-invitation-field ... /> yang dapat digunakan.',
            ]);
        }

        $components = [];
        $seenKeys = [];
        foreach ($matches[1] as $index => $attributes) {
            $component = $this->parseAttributes($attributes, $index);
            if (isset($seenKeys[$component['key']])) {
                throw ValidationException::withMessages([
                    'source_blade' => "Field key {$component['key']} hanya boleh dideklarasikan satu kali.",
                ]);
            }
            $seenKeys[$component['key']] = true;
            $components[] = $component;
        }

        if ($components === []) {
            throw ValidationException::withMessages([
                'source_blade' => 'Tambahkan minimal satu deklarasi <x-invitation-field ... />.',
            ]);
        }

        return $components;
    }

    public function configureComponents(array $detected, array $configuration = []): array
    {
        $detectedByKey = collect($detected)->keyBy('key');
        if (array_diff(array_keys($configuration), $detectedByKey->keys()->all()) !== []) {
            throw ValidationException::withMessages([
                'components' => 'Konfigurasi berisi field yang tidak ditemukan di source template.',
            ]);
        }

        $configured = [];
        foreach ($detected as $component) {
            $updates = $configuration[$component['key']] ?? [];
            if (! is_array($updates)) {
                throw ValidationException::withMessages([
                    'components' => 'Konfigurasi komponen tidak valid.',
                ]);
            }

            $component['label'] = trim((string) ($updates['label'] ?? $component['label']));
            $component['order'] = filter_var(
                $updates['order'] ?? $component['order'],
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 0]]
            );
            if ($component['label'] === '' || mb_strlen($component['label']) > 150 || $component['order'] === false) {
                throw ValidationException::withMessages([
                    'components' => 'Label komponen wajib diisi dan urutan harus berupa angka nol atau lebih.',
                ]);
            }

            foreach (['required', 'editable', 'active'] as $flag) {
                $value = $updates[$flag] ?? $component[$flag];
                if (! in_array($value, [true, false, 1, 0, '1', '0'], true)) {
                    throw ValidationException::withMessages([
                        'components' => "Pengaturan {$flag} untuk {$component['key']} tidak valid.",
                    ]);
                }
                $component[$flag] = filter_var($value, FILTER_VALIDATE_BOOLEAN);
            }
            $configured[] = $component;
        }

        return $configured;
    }

    public function createVersion(Template $template, string $source, array $configuration = [], ?int $actorId = null): TemplateVersion
    {
        $components = $this->configureComponents(
            $this->inspectSource($source),
            $configuration
        );
        $path = 'templates/source/'.Str::uuid().'.blade.php';
        if (! Storage::disk('local')->put($path, $source)) {
            throw new \RuntimeException('Source template tidak dapat disimpan ke private storage.');
        }

        try {
            return DB::transaction(function () use ($template, $path, $components, $actorId): TemplateVersion {
                $lockedTemplate = Template::query()->whereKey($template->id)->lockForUpdate()->firstOrFail();
                $version = (int) $lockedTemplate->versions()->max('version') + 1;

                return $lockedTemplate->versions()->create([
                    'version' => $version,
                    'source_path' => $path,
                    'components' => $components,
                    'created_by' => $actorId,
                ]);
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }
    }

    public function renderMarkup(string $source, array $components, array $values, int $invitationId): string
    {
        $index = 0;
        $placeholders = [];
        $markup = preg_replace_callback(
            '/<x-invitation-field\b([^>]*)\/\s*>/i',
            function (array $match) use (&$index, &$placeholders, $components): string {
                $component = $components[$index] ?? null;
                abort_if(! is_array($component), 500, 'Versi template tidak cocok dengan source-nya.');
                $token = 'ELEA_DYNAMIC_FIELD_'.Str::random(24).'_'.$index;
                $placeholders[$token] = $component;
                $index++;

                return '<span>'.$token.'</span>';
            },
            $source
        );

        $markup = $this->sanitizeHtml((string) $markup);
        foreach ($placeholders as $token => $component) {
            $markup = str_replace(
                $token,
                $this->renderComponent($component, $values[$component['key']] ?? $component['default'], $invitationId),
                $markup
            );
        }

        return $markup;
    }

    public function defaultValues(array $components): array
    {
        $values = [];
        foreach ($components as $component) {
            if ($component['active'] && $component['editable']) {
                $values[$component['key']] = $component['default'];
            }
        }

        return $values;
    }

    private function parseAttributes(string $source, int $index): array
    {
        preg_match_all('/([a-z][a-z0-9_-]*)\s*=\s*(?:"([^"]*)"|\'([^\']*)\')/i', $source, $matches, PREG_SET_ORDER);
        $remaining = preg_replace('/([a-z][a-z0-9_-]*)\s*=\s*(?:"[^"]*"|\'[^\']*\')/i', '', $source);
        if (trim((string) $remaining) !== '') {
            throw ValidationException::withMessages([
                'source_blade' => 'Atribut komponen harus menggunakan nilai dalam tanda kutip.',
            ]);
        }

        $attributes = [];
        foreach ($matches as $match) {
            $key = strtolower($match[1]);
            if (array_key_exists($key, $attributes)) {
                throw ValidationException::withMessages([
                    'source_blade' => "Atribut {$key} tidak boleh berulang.",
                ]);
            }
            $doubleQuoted = $match[2] ?? '';
            $attributes[$key] = $doubleQuoted !== '' ? $doubleQuoted : ($match[3] ?? '');
        }

        $allowed = ['name', 'type', 'label', 'default', 'required', 'editable', 'locked', 'active', 'order', 'min', 'max', 'max_length'];
        if (array_diff(array_keys($attributes), $allowed) !== []) {
            throw ValidationException::withMessages([
                'source_blade' => 'Ditemukan atribut komponen yang tidak didukung.',
            ]);
        }

        $key = $attributes['name'] ?? '';
        $type = $attributes['type'] ?? '';
        $label = trim($attributes['label'] ?? '');
        if (! preg_match('/\A[a-z][a-z0-9_]{0,63}\z/', $key)
            || ! in_array($type, self::COMPONENT_TYPES, true)
            || $label === ''
            || mb_strlen($label) > 150) {
            throw ValidationException::withMessages([
                'source_blade' => 'Setiap field wajib memiliki name unik, type yang didukung, dan label maksimal 150 karakter.',
            ]);
        }

        foreach (['required', 'editable', 'locked', 'active'] as $flag) {
            if (isset($attributes[$flag]) && ! in_array(strtolower($attributes[$flag]), ['true', 'false', '1', '0'], true)) {
                throw ValidationException::withMessages([
                    'source_blade' => "Nilai {$flag} harus true atau false.",
                ]);
            }
        }
        foreach (['min', 'max', 'max_length', 'order'] as $number) {
            if (isset($attributes[$number]) && (! ctype_digit($attributes[$number]) || (int) $attributes[$number] > 10000)) {
                throw ValidationException::withMessages([
                    'source_blade' => "Nilai {$number} harus berupa bilangan bulat yang valid.",
                ]);
            }
        }
        if (isset($attributes['default']) && mb_strlen($attributes['default']) > 500) {
            throw ValidationException::withMessages([
                'source_blade' => 'Nilai default komponen maksimal 500 karakter.',
            ]);
        }

        return [
            'key' => $key,
            'type' => $type,
            'label' => $label,
            'default' => $attributes['default'] ?? '',
            'required' => filter_var($attributes['required'] ?? false, FILTER_VALIDATE_BOOLEAN),
            'editable' => ! filter_var($attributes['locked'] ?? false, FILTER_VALIDATE_BOOLEAN)
                && filter_var($attributes['editable'] ?? true, FILTER_VALIDATE_BOOLEAN),
            'active' => filter_var($attributes['active'] ?? true, FILTER_VALIDATE_BOOLEAN),
            'order' => isset($attributes['order']) ? (int) $attributes['order'] : $index,
            'min' => isset($attributes['min']) ? (int) $attributes['min'] : null,
            'max' => isset($attributes['max']) ? (int) $attributes['max'] : null,
            'max_length' => isset($attributes['max_length']) ? (int) $attributes['max_length'] : 2000,
        ];
    }

    private function sanitizeHtml(string $html): string
    {
        $document = new \DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $rootId = 'dynamic-template-root-'.Str::random(12);
        $document->loadHTML(
            '<?xml encoding="UTF-8"><div id="'.$rootId.'">'.$html.'</div>',
            LIBXML_HTML_NODEFDTD | LIBXML_HTML_NOIMPLIED
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $xpath = new \DOMXPath($document);
        $root = $xpath->query('//*[@id="'.$rootId.'"]')?->item(0);
        if (! $root instanceof \DOMElement) {
            throw ValidationException::withMessages([
                'source_blade' => 'Markup template tidak dapat dibaca.',
            ]);
        }

        $this->sanitizeNode($root);
        $output = '';
        foreach ($root->childNodes as $child) {
            $output .= $document->saveHTML($child);
        }

        return $output;
    }

    private function sanitizeNode(\DOMNode $parent): void
    {
        foreach (iterator_to_array($parent->childNodes) as $node) {
            if (! $node instanceof \DOMElement) {
                continue;
            }

            $tag = strtolower($node->tagName);
            if (! in_array($tag, self::SAFE_TAGS, true)) {
                if (in_array($tag, ['script', 'iframe', 'object', 'embed', 'form', 'input', 'button', 'link', 'base'], true)) {
                    $parent->removeChild($node);
                } else {
                    while ($node->firstChild) {
                        $parent->insertBefore($node->firstChild, $node);
                    }
                    $parent->removeChild($node);
                }
                continue;
            }

            if ($tag === 'style') {
                $node->textContent = $this->sanitizeCss($node->textContent);
                continue;
            }

            foreach (iterator_to_array($node->attributes) as $attribute) {
                $name = strtolower($attribute->name);
                $value = trim($attribute->value);
                $allowed = in_array($name, [
                    'class', 'id', 'title', 'alt', 'role', 'aria-label', 'aria-hidden',
                    'href', 'src', 'target', 'rel', 'width', 'height', 'datetime',
                    'loading', 'decoding', 'style',
                ], true);
                if (! $allowed) {
                    $node->removeAttributeNode($attribute);

                    continue;
                }
                if (in_array($name, ['href', 'src'], true) && ! $this->safeUrl($value, $name === 'src')) {
                    $node->removeAttributeNode($attribute);

                    continue;
                }
                if ($name === 'style') {
                    $node->setAttribute('style', $this->sanitizeDeclarations($value));
                }
                if (in_array($name, ['class', 'id'], true) && ! preg_match('/\A[A-Za-z0-9 _-]{0,300}\z/', $value)) {
                    $node->removeAttributeNode($attribute);
                }
            }

            if ($tag === 'a' && $node->getAttribute('target') === '_blank') {
                $node->setAttribute('rel', 'noopener noreferrer');
            }
            $this->sanitizeNode($node);
        }
    }

    private function sanitizeCss(string $css): string
    {
        if (preg_match('/@|url\s*\(|expression|javascript|\\\\/i', $css)) {
            return '';
        }

        preg_match_all('/([^{}]+)\{([^{}]*)\}/', $css, $matches, PREG_SET_ORDER);
        $safeRules = [];
        foreach ($matches as $match) {
            $selector = trim($match[1]);
            if (! preg_match('/\A(?:[a-z][a-z0-9-]*|[.#][A-Za-z][A-Za-z0-9_-]*)(?:\s+(?:[a-z][a-z0-9-]*|[.#][A-Za-z][A-Za-z0-9_-]*))*\z/i', $selector)) {
                continue;
            }
            $declarations = $this->sanitizeDeclarations($match[2]);
            if ($declarations !== '') {
                $safeRules[] = $selector.'{'.$declarations.'}';
            }
        }

        return implode('', $safeRules);
    }

    private function sanitizeDeclarations(string $style): string
    {
        $allowedProperties = [
            'color', 'background-color', 'font-family', 'font-size', 'font-weight',
            'font-style', 'text-align', 'text-decoration', 'line-height',
            'letter-spacing', 'margin', 'margin-top', 'margin-right', 'margin-bottom',
            'margin-left', 'padding', 'padding-top', 'padding-right', 'padding-bottom',
            'padding-left', 'border', 'border-color', 'border-width', 'border-style',
            'border-radius', 'width', 'max-width', 'height', 'min-height', 'display',
            'align-items', 'justify-content', 'gap', 'opacity',
        ];
        $safe = [];
        foreach (explode(';', $style) as $declaration) {
            if (! str_contains($declaration, ':')) {
                continue;
            }
            [$property, $value] = array_map('trim', explode(':', $declaration, 2));
            if (! in_array(strtolower($property), $allowedProperties, true)
                || $value === ''
                || preg_match('/[{}<>\\\\]|url\s*\(|expression|javascript|@/i', $value)) {
                continue;
            }
            $safe[] = strtolower($property).':'.$value;
        }

        return implode(';', $safe);
    }

    private function safeUrl(string $url, bool $isImage): bool
    {
        if ($url === '' || str_starts_with($url, '#')) {
            return true;
        }
        if (str_starts_with($url, '/')) {
            return ! str_starts_with($url, '//');
        }
        $parts = parse_url($url);
        if (! is_array($parts)) {
            return false;
        }
        $scheme = strtolower($parts['scheme'] ?? '');

        return in_array($scheme, $isImage ? ['https', 'http'] : ['https', 'http', 'mailto', 'tel'], true);
    }

    private function renderComponent(array $component, mixed $value, int $invitationId): string
    {
        if (! ($component['active'] ?? false)) {
            return '';
        }
        $label = e($component['label']);
        if (is_array($value)) {
            $content = $this->renderGallery($value, $invitationId);
        } elseif ($component['type'] === 'image') {
            $content = $this->renderImage(is_string($value) ? $value : '', $invitationId, $component['label']);
        } elseif ($component['type'] === 'music_library') {
            $content = $this->renderAudio(is_string($value) ? $value : '');
        } elseif (in_array($component['type'], ['google_maps', 'video'], true) && is_string($value) && $this->safeUrl($value, false)) {
            $content = $value === ''
                ? ''
                : '<a href="'.e($value).'" target="_blank" rel="noopener noreferrer">'.e($value).'</a>';
        } elseif ($component['type'] === 'rsvp') {
            $content = in_array($value, [true, 1, '1', 'yes'], true) ? 'Ya' : 'Belum';
        } elseif (in_array($component['type'], ['date', 'time', 'datetime', 'countdown'], true) && is_string($value)) {
            $content = $value === '' ? '' : '<time datetime="'.e($value).'">'.e($value).'</time>';
        } elseif (is_scalar($value)) {
            $content = nl2br(e((string) $value));
        } else {
            $content = '';
        }

        if ($content === '') {
            return '';
        }

        return '<div class="invitation-field invitation-field-'.e($component['type']).'"><span class="invitation-field-label">'.$label.'</span><div class="invitation-field-value">'.$content.'</div></div>';
    }

    private function renderGallery(array $paths, int $invitationId): string
    {
        $images = [];
        foreach ($paths as $path) {
            if (is_string($path)) {
                $image = $this->renderImage($path, $invitationId, 'Foto galeri');
                if ($image !== '') {
                    $images[] = $image;
                }
            }
        }

        return implode('', $images);
    }

    private function renderImage(string $path, int $invitationId, string $alt): string
    {
        $prefix = 'invitations/'.$invitationId.'/media/';
        if (! str_starts_with($path, $prefix)
            || str_contains($path, '..')
            || ! Storage::disk('public')->exists($path)) {
            return '';
        }

        return '<img src="'.e(Storage::disk('public')->url($path)).'" alt="'.e($alt).'" loading="lazy">';
    }

    private function renderAudio(string $path): string
    {
        if (! preg_match('/\Amusic\/library\/[A-Za-z0-9][A-Za-z0-9._-]*\.(?:mp3|ogg|wav)\z/i', $path)
            || ! Storage::disk('public')->exists($path)) {
            return '';
        }

        return '<audio controls preload="none"><source src="'.e(Storage::disk('public')->url($path)).'"></audio>';
    }
}
