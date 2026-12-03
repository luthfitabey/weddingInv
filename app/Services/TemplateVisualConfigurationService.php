<?php

namespace App\Services;

use App\Models\Invitation;
use App\Models\Template;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class TemplateVisualConfigurationService
{
    private const FONT_OPTIONS = [
        'Cormorant Garamond', 'DM Serif Display', 'Playfair Display',
        'Inter', 'Lato', 'Montserrat', 'Poppins',
    ];

    private const COVER_LAYOUTS = ['centered', 'editorial', 'botanical', 'classic', 'ceremonial'];

    private const SECTION_KEYS = [
        'quote', 'events', 'streaming', 'stories', 'gallery', 'music', 'countdown',
    ];

    private const SETTING_TYPES = [
        'primary' => 'color',
        'secondary' => 'color',
        'accent' => 'color',
        'font_heading' => 'font',
        'font_body' => 'font',
        'cover_layout' => 'select',
        'decorations' => 'toggle',
    ];

    public function configurationForTemplate(Template $template): array
    {
        if (is_array($template->visual_config)) {
            return $this->validateDefinition($template->visual_config, $template->source_type !== 'dynamic');
        }

        if ($template->source_type === 'dynamic') {
            return $this->dynamicDefault();
        }

        if (blank($template->registry_key)) {
            return $this->emptyConfiguration();
        }

        return $this->configurationForRegistry((string) $template->registry_key);
    }

    public function configurationForRegistry(string $registryKey): array
    {
        $configuration = config("invitation_templates.{$registryKey}.visual");
        if (! is_array($configuration)) {
            throw new InvalidArgumentException("Konfigurasi visual template tidak ditemukan: {$registryKey}");
        }

        return $this->validateDefinition($configuration);
    }

    public function configurationForInvitation(Invitation $invitation): array
    {
        $content = $invitation->relationLoaded('contents')
            ? $invitation->contents->firstWhere('tab', 'pengaturan-tampilan')
            : $invitation->contents()->where('tab', 'pengaturan-tampilan')->first();
        $snapshot = $content?->data['visual_schema'] ?? null;

        if (is_array($snapshot)) {
            return $this->validateDefinition($snapshot, $invitation->template?->source_type !== 'dynamic');
        }

        $template = $invitation->relationLoaded('template')
            ? $invitation->template
            : $invitation->template()->firstOrFail();

        if ($template->source_type === 'dynamic') {
            return $this->dynamicDefault();
        }

        if (blank($template->registry_key)) {
            return $this->emptyConfiguration();
        }

        return $this->configurationForRegistry((string) $template->registry_key);
    }

    public function dynamicDefault(): array
    {
        return [
            'settings' => [
                'primary' => $this->setting('Warna utama', 'color', '#9d8663', ['#9d8663', '#b08d57', '#3d4a43'], 'Warna'),
                'secondary' => $this->setting('Warna latar', 'color', '#f4efe5', ['#f4efe5', '#f4e4df', '#dfe5df'], 'Warna'),
                'accent' => $this->setting('Warna aksen', 'color', '#b08d57', ['#b08d57', '#c58e82', '#819184'], 'Warna'),
                'font_heading' => $this->setting('Font judul', 'font', 'Cormorant Garamond', ['Cormorant Garamond', 'DM Serif Display', 'Playfair Display'], 'Tipografi'),
                'font_body' => $this->setting('Font isi', 'font', 'Inter', ['Inter', 'Lato', 'Montserrat', 'Poppins'], 'Tipografi'),
            ],
            'sections' => [],
            'section_order' => [],
        ];
    }

    private function emptyConfiguration(): array
    {
        return [
            'settings' => [],
            'sections' => [],
            'section_order' => [],
        ];
    }

    public function validateDefinition(array $configuration, bool $allowSections = true): array
    {
        if (array_diff(array_keys($configuration), ['settings', 'sections', 'section_order']) !== []
            || ! is_array($configuration['settings'] ?? null)
            || ! is_array($configuration['sections'] ?? [])
            || ! is_array($configuration['section_order'] ?? [])) {
            $this->invalidDefinition();
        }

        $settings = $configuration['settings'];
        if (count($settings) > count(self::SETTING_TYPES)) {
            $this->invalidDefinition();
        }
        if (! $allowSections
            && array_diff(array_keys($settings), ['primary', 'secondary', 'accent', 'font_heading', 'font_body']) !== []) {
            $this->invalidDefinition();
        }
        foreach ($settings as $key => $setting) {
            $this->validateSettingDefinition((string) $key, $setting);
        }

        $sections = $configuration['sections'] ?? [];
        if (count($sections) > count(self::SECTION_KEYS)) {
            $this->invalidDefinition();
        }
        foreach ($sections as $key => $section) {
            if (! in_array($key, self::SECTION_KEYS, true)
                || ! is_array($section)
                || array_diff(array_keys($section), ['label', 'default', 'editable', 'required', 'orderable', 'active']) !== []
                || ! is_string($section['label'] ?? null)
                || trim($section['label']) === ''
                || mb_strlen($section['label']) > 100) {
                $this->invalidDefinition();
            }
            foreach (['default', 'editable', 'required', 'orderable', 'active'] as $flag) {
                if (! is_bool($section[$flag] ?? null)) {
                    $this->invalidDefinition();
                }
            }
            if ($section['required'] && ! $section['default']) {
                $this->invalidDefinition();
            }
        }

        $order = $configuration['section_order'] ?? [];
        if (! array_is_list($order)
            || count(array_filter($order, 'is_string')) !== count($order)
            || count($order) !== count(array_unique($order))
            || array_diff($order, array_keys($sections)) !== []
            || array_diff(
                array_keys(array_filter($sections, fn (array $section): bool => $section['active'] && $section['orderable'])),
                $order
            ) !== []) {
            $this->invalidDefinition();
        }

        if (! $allowSections && ($sections !== [] || $order !== [])) {
            throw ValidationException::withMessages([
                'visual_config' => 'Template dinamis hanya dapat menggunakan warna dan tipografi karena markup-nya tidak memiliki kontrak section bersama.',
            ]);
        }

        return [
            'settings' => $settings,
            'sections' => $sections,
            'section_order' => array_values($order),
        ];
    }

    public function defaultValues(array $configuration): array
    {
        $theme = [];
        foreach ($configuration['settings'] as $key => $setting) {
            $theme[$key] = $setting['default'];
        }

        $theme['sections'] = [];
        foreach ($configuration['sections'] as $key => $section) {
            if ($section['active']) {
                $theme['sections'][$key] = $section['default'];
            }
        }
        $theme['section_order'] = $configuration['section_order'];

        return $theme;
    }

    public function editorValues(Invitation $invitation, array $configuration): array
    {
        $content = $invitation->relationLoaded('contents')
            ? $invitation->contents->firstWhere('tab', 'pengaturan-tampilan')
            : $invitation->contents()->where('tab', 'pengaturan-tampilan')->first();
        $saved = is_array($content?->data['theme'] ?? null) ? $content->data['theme'] : [];

        return $this->renderValues($saved, $configuration);
    }

    public function validateUserSubmission(Invitation $invitation, array $submitted, array $configuration): array
    {
        $content = $invitation->relationLoaded('contents')
            ? $invitation->contents->firstWhere('tab', 'pengaturan-tampilan')
            : $invitation->contents()->where('tab', 'pengaturan-tampilan')->first();
        $current = is_array($content?->data['theme'] ?? null) ? $content->data['theme'] : [];
        $values = $this->renderValues($current, $configuration);
        $allowedKeys = [];

        foreach ($configuration['settings'] as $key => $setting) {
            if ($setting['active'] && $setting['editable']) {
                $allowedKeys[] = $key;
            }
        }
        if ($configuration['sections'] !== []) {
            $allowedKeys[] = 'sections';
        }
        if ($configuration['section_order'] !== []) {
            $allowedKeys[] = 'section_order';
        }
        if (array_diff(array_keys($submitted), $allowedKeys) !== []) {
            throw ValidationException::withMessages([
                'theme' => 'Konfigurasi berisi opsi visual yang tidak diizinkan untuk template ini.',
            ]);
        }

        foreach ($configuration['settings'] as $key => $setting) {
            if (! array_key_exists($key, $submitted)) {
                continue;
            }
            $values[$key] = $this->validateSettingValue(
                $key,
                $submitted[$key],
                $setting,
                $values[$key] ?? null
            );
        }

        if (array_key_exists('sections', $submitted)) {
            if (! is_array($submitted['sections'])) {
                throw ValidationException::withMessages(['theme.sections' => 'Pilihan section tidak valid.']);
            }
            $editableSections = array_keys(array_filter(
                $configuration['sections'],
                fn (array $section): bool => $section['active'] && $section['editable']
            ));
            if (array_diff(array_keys($submitted['sections']), $editableSections) !== []) {
                throw ValidationException::withMessages([
                    'theme.sections' => 'Section tersebut tidak dapat diubah pada template ini.',
                ]);
            }
            foreach ($submitted['sections'] as $key => $value) {
                $section = $configuration['sections'][$key];
                $boolean = $this->booleanValue($value);
                if ($boolean === null || ($section['required'] && ! $boolean)) {
                    throw ValidationException::withMessages([
                        'theme.sections.'.$key => 'Section wajib ditampilkan dan pilihan harus berupa ya atau tidak.',
                    ]);
                }
                $values['sections'][$key] = $boolean;
            }
        }

        if (array_key_exists('section_order', $submitted)) {
            $order = $submitted['section_order'];
            if (! is_array($order)
                || ! array_is_list($order)
                || count(array_filter($order, 'is_string')) !== count($order)
                || count($order) !== count($configuration['section_order'])
                || count($order) !== count(array_unique($order))
                || array_diff($order, $configuration['section_order']) !== []) {
                throw ValidationException::withMessages([
                    'theme.section_order' => 'Urutan section tidak valid untuk template ini.',
                ]);
            }
            $values['section_order'] = array_values($order);
        }

        return $values;
    }

    public function renderValues(array $saved, array $configuration): array
    {
        $defaults = $this->defaultValues($configuration);
        $theme = $defaults;

        foreach ($configuration['settings'] as $key => $setting) {
            $value = $saved[$key] ?? null;
            if ($this->isSafeSettingValue($key, $value)) {
                $theme[$key] = $value;
            }
        }

        $savedSections = is_array($saved['sections'] ?? null) ? $saved['sections'] : [];
        foreach ($configuration['sections'] as $key => $section) {
            $value = $savedSections[$key] ?? null;
            if (! $section['active']) {
                $theme['sections'][$key] = false;

                continue;
            }
            $boolean = $this->booleanValue($value);
            $theme['sections'][$key] = $section['required']
                ? true
                : ($boolean ?? $section['default']);
        }

        $savedOrder = $saved['section_order'] ?? null;
        if (is_array($savedOrder)
            && array_is_list($savedOrder)
            && count($savedOrder) === count($configuration['section_order'])
            && count(array_filter($savedOrder, 'is_string')) === count($savedOrder)
            && count($savedOrder) === count(array_unique($savedOrder))
            && array_diff($savedOrder, $configuration['section_order']) === []) {
            $theme['section_order'] = array_values($savedOrder);
        }

        $theme['section_order_map'] = array_flip($theme['section_order']);

        return $theme;
    }

    private function validateSettingDefinition(string $key, mixed $setting): void
    {
        if (! array_key_exists($key, self::SETTING_TYPES)
            || ! is_array($setting)
            || array_diff(array_keys($setting), ['label', 'type', 'default', 'options', 'editable', 'active', 'category']) !== []
            || ! is_string($setting['label'] ?? null)
            || trim($setting['label']) === ''
            || mb_strlen($setting['label']) > 100
            || ($setting['type'] ?? null) !== self::SETTING_TYPES[$key]
            || ! is_bool($setting['editable'] ?? null)
            || ! is_bool($setting['active'] ?? null)
            || ! is_string($setting['category'] ?? null)
            || trim($setting['category']) === ''
            || mb_strlen($setting['category']) > 40
            || ! is_array($setting['options'] ?? null)
            || ! array_is_list($setting['options'])) {
            $this->invalidDefinition();
        }

        $options = $setting['options'];
        foreach ($options as $option) {
            $valid = match (self::SETTING_TYPES[$key]) {
                'color' => is_string($option) && preg_match('/\A#[0-9A-Fa-f]{6}\z/', $option) === 1,
                'font' => is_string($option) && in_array($option, self::FONT_OPTIONS, true),
                'select' => is_string($option) && in_array($option, self::COVER_LAYOUTS, true),
                'toggle' => false,
                default => false,
            };
            if (! $valid) {
                $this->invalidDefinition();
            }
        }
        if (count($options) !== count(array_unique($options))) {
            $this->invalidDefinition();
        }
        if (count($options) > 20
            || (self::SETTING_TYPES[$key] === 'color' && $options === [])) {
            $this->invalidDefinition();
        }

        $default = $setting['default'] ?? null;
        if (self::SETTING_TYPES[$key] === 'toggle') {
            if (! is_bool($default) || $options !== []) {
                $this->invalidDefinition();
            }
        } elseif (! is_string($default)
            || ! $this->isSafeSettingValue($key, $default)
            || ($options !== [] && ! in_array($default, $options, true))) {
            $this->invalidDefinition();
        }
        if (in_array(self::SETTING_TYPES[$key], ['font', 'select'], true) && $options === []) {
            $this->invalidDefinition();
        }
    }

    private function validateSettingValue(string $key, mixed $value, array $definition, mixed $current): mixed
    {
        if ($this->isSafeSettingValue($key, $value)
            && is_string($value)
            && $value === $current) {
            return $value;
        }

        if (self::SETTING_TYPES[$key] === 'toggle') {
            $boolean = $this->booleanValue($value);
            if ($boolean !== null) {
                return $boolean;
            }
        } elseif ($this->isSafeSettingValue($key, $value)
            && (self::SETTING_TYPES[$key] === 'color'
                ? ($definition['options'] === [] || in_array($value, $definition['options'], true))
                : in_array($value, $definition['options'], true))) {
            return $value;
        }

        throw ValidationException::withMessages([
            'theme.'.$key => 'Nilai visual tidak termasuk opsi yang diizinkan oleh template.',
        ]);
    }

    private function isSafeSettingValue(string $key, mixed $value): bool
    {
        return match (self::SETTING_TYPES[$key] ?? null) {
            'color' => is_string($value) && preg_match('/\A#[0-9A-Fa-f]{6}\z/', $value) === 1,
            'font' => is_string($value) && in_array($value, self::FONT_OPTIONS, true),
            'select' => is_string($value) && in_array($value, self::COVER_LAYOUTS, true),
            'toggle' => $this->booleanValue($value) !== null,
            default => false,
        };
    }

    private function booleanValue(mixed $value): ?bool
    {
        if (in_array($value, [true, 1, '1'], true)) {
            return true;
        }
        if (in_array($value, [false, 0, '0'], true)) {
            return false;
        }

        return null;
    }

    private function setting(string $label, string $type, mixed $default, array $options, string $category): array
    {
        return [
            'label' => $label,
            'type' => $type,
            'default' => $default,
            'options' => $options,
            'editable' => true,
            'active' => true,
            'category' => $category,
        ];
    }

    private function invalidDefinition(): never
    {
        throw ValidationException::withMessages([
            'visual_config' => 'Konfigurasi visual harus menggunakan key dan tipe pengaturan yang didukung aplikasi.',
        ]);
    }
}
