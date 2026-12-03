<?php

$makeVisualConfiguration = static function (
    string $primary,
    string $secondary,
    string $accent,
    array $palette,
    array $headingFonts,
    array $coverLayouts,
    array $sectionKeys,
    bool $decorations
): array {
    $setting = static fn (string $label, string $type, mixed $default, array $options, string $category): array => [
        'label' => $label,
        'type' => $type,
        'default' => $default,
        'options' => $options,
        'editable' => true,
        'active' => true,
        'category' => $category,
    ];
    $sectionLabels = [
        'quote' => 'Kutipan',
        'events' => 'Detail acara',
        'streaming' => 'Live streaming',
        'stories' => 'Love story',
        'gallery' => 'Galeri',
        'music' => 'Musik',
        'countdown' => 'Countdown',
    ];
    $sections = [];
    foreach ($sectionKeys as $key) {
        $sections[$key] = [
            'label' => $sectionLabels[$key],
            'default' => true,
            'editable' => true,
            'required' => false,
            'orderable' => $key !== 'countdown',
            'active' => true,
        ];
    }

    return [
        'settings' => [
            'primary' => $setting('Warna utama', 'color', $primary, $palette, 'Warna'),
            'secondary' => $setting('Warna latar', 'color', $secondary, $palette, 'Warna'),
            'accent' => $setting('Warna aksen', 'color', $accent, $palette, 'Warna'),
            'font_heading' => $setting('Font judul', 'font', $headingFonts[0], $headingFonts, 'Tipografi'),
            'font_body' => $setting('Font isi', 'font', 'Inter', ['Inter', 'Lato', 'Montserrat', 'Poppins'], 'Tipografi'),
            'cover_layout' => $setting('Layout cover', 'select', $coverLayouts[0], $coverLayouts, 'Cover'),
            'decorations' => $setting('Ornamen cover', 'toggle', $decorations, [], 'Cover'),
        ],
        'sections' => $sections,
        'section_order' => array_values(array_filter($sectionKeys, fn (string $key): bool => $key !== 'countdown')),
    ];
};

return [
    'minimalist-elegant' => [
        'view' => 'templates.minimalist-elegant.index',
        'name' => 'Minimalist Elegant',
        'event_types' => ['Wedding', 'Lamaran'],
        'theme' => [
            'primary' => '#9d8663',
            'secondary' => '#f4efe5',
            'font_heading' => 'Cormorant Garamond',
            'font_body' => 'Inter',
        ],
        'visual' => $makeVisualConfiguration(
            '#9d8663',
            '#f4efe5',
            '#b08d57',
            ['#9d8663', '#6f6658', '#b08d57', '#f4efe5', '#fffaf2'],
            ['Cormorant Garamond', 'Playfair Display', 'DM Serif Display'],
            ['centered', 'editorial'],
            ['quote', 'events', 'streaming', 'stories', 'gallery', 'music', 'countdown'],
            false
        ),
        'fields' => [
            'title', 'guest_name', 'couple', 'events', 'stories', 'gallery',
            'music', 'rsvp_enabled', 'rsvp_maybe_enabled', 'wishes_enabled',
            'guest_token', 'guest_rsvp', 'wishes', 'gift_accounts', 'theme', 'seo',
        ],
    ],
    'floral-romantic' => [
        'view' => 'templates.floral-romantic.index',
        'name' => 'Floral Romantic',
        'event_types' => ['Wedding', 'Lamaran'],
        'theme' => [
            'primary' => '#b67972',
            'secondary' => '#f4e4df',
            'font_heading' => 'Cormorant Garamond',
            'font_body' => 'Inter',
        ],
        'visual' => $makeVisualConfiguration(
            '#b67972',
            '#f4e4df',
            '#c58e82',
            ['#b67972', '#c58e82', '#edcfc6', '#f4e4df', '#fff8f4'],
            ['Cormorant Garamond', 'Playfair Display'],
            ['botanical', 'centered'],
            ['quote', 'events', 'streaming', 'stories', 'gallery', 'music', 'countdown'],
            true
        ),
        'fields' => ['title', 'guest_name', 'couple', 'events', 'stories', 'gallery', 'music', 'rsvp_enabled', 'rsvp_maybe_enabled', 'wishes_enabled', 'guest_token', 'guest_rsvp', 'wishes', 'gift_accounts', 'theme', 'seo'],
    ],
    'classic-luxury' => [
        'view' => 'templates.classic-luxury.index',
        'name' => 'Classic Luxury',
        'event_types' => ['Wedding', 'Lamaran'],
        'theme' => [
            'primary' => '#b08d57',
            'secondary' => '#241f19',
            'font_heading' => 'Cormorant Garamond',
            'font_body' => 'Inter',
        ],
        'visual' => $makeVisualConfiguration(
            '#b08d57',
            '#241f19',
            '#d1b779',
            ['#b08d57', '#d1b779', '#8f7040', '#241f19', '#f3ead8'],
            ['Cormorant Garamond', 'DM Serif Display', 'Playfair Display'],
            ['classic', 'editorial'],
            ['quote', 'events', 'streaming', 'stories', 'gallery', 'music', 'countdown'],
            true
        ),
        'fields' => ['title', 'guest_name', 'couple', 'events', 'stories', 'gallery', 'music', 'rsvp_enabled', 'rsvp_maybe_enabled', 'wishes_enabled', 'guest_token', 'guest_rsvp', 'wishes', 'gift_accounts', 'theme', 'seo'],
    ],
    'traditional-javanese' => [
        'view' => 'templates.traditional-javanese.index',
        'name' => 'Traditional Javanese',
        'event_types' => ['Wedding', 'Lamaran'],
        'theme' => [
            'primary' => '#c6a45c',
            'secondary' => '#1f241d',
            'font_heading' => 'DM Serif Display',
            'font_body' => 'Inter',
        ],
        'visual' => $makeVisualConfiguration(
            '#c6a45c',
            '#1f241d',
            '#e0c779',
            ['#c6a45c', '#e0c779', '#8b6f35', '#1f241d', '#f4eddc'],
            ['DM Serif Display', 'Cormorant Garamond'],
            ['ceremonial', 'centered'],
            ['quote', 'events', 'stories', 'gallery', 'music', 'countdown'],
            true
        ),
        'fields' => ['title', 'guest_name', 'couple', 'events', 'stories', 'gallery', 'music', 'rsvp_enabled', 'rsvp_maybe_enabled', 'wishes_enabled', 'guest_token', 'guest_rsvp', 'wishes', 'gift_accounts', 'theme', 'seo'],
    ],
    'modern-contemporary' => [
        'view' => 'templates.modern-contemporary.index',
        'name' => 'Modern Contemporary',
        'event_types' => ['Wedding', 'Lamaran', 'Ulang Tahun'],
        'theme' => [
            'primary' => '#3d4a43',
            'secondary' => '#dfe5df',
            'font_heading' => 'DM Serif Display',
            'font_body' => 'Inter',
        ],
        'visual' => $makeVisualConfiguration(
            '#3d4a43',
            '#dfe5df',
            '#819184',
            ['#3d4a43', '#819184', '#b8c5b9', '#dfe5df', '#f3f5f2'],
            ['DM Serif Display', 'Playfair Display', 'Cormorant Garamond'],
            ['editorial', 'centered'],
            ['quote', 'events', 'streaming', 'stories', 'gallery', 'music', 'countdown'],
            false
        ),
        'fields' => ['title', 'guest_name', 'couple', 'events', 'stories', 'gallery', 'music', 'rsvp_enabled', 'rsvp_maybe_enabled', 'wishes_enabled', 'guest_token', 'guest_rsvp', 'wishes', 'gift_accounts', 'theme', 'seo'],
    ],
];
