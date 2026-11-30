<?php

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
        'fields' => ['title', 'guest_name', 'couple', 'events', 'stories', 'gallery', 'music', 'rsvp_enabled', 'rsvp_maybe_enabled', 'wishes_enabled', 'guest_token', 'guest_rsvp', 'wishes', 'gift_accounts', 'theme', 'seo'],
    ],
];
