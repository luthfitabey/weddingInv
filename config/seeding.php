<?php

return [
    'brand_name' => env('APP_BRAND_NAME', "Elora's Invitation"),

    'initial_users' => [
        'super-admin' => [
            'name' => 'Super Admin',
            'email' => env('APP_SEED_SUPER_ADMIN_EMAIL'),
            'password' => env('APP_SEED_SUPER_ADMIN_PASSWORD'),
        ],
        'admin' => [
            'name' => 'Admin',
            'email' => env('APP_SEED_ADMIN_EMAIL'),
            'password' => env('APP_SEED_ADMIN_PASSWORD'),
        ],
        'accounting' => [
            'name' => 'Accounting',
            'email' => env('APP_SEED_ACCOUNTING_EMAIL'),
            'password' => env('APP_SEED_ACCOUNTING_PASSWORD'),
        ],
    ],

    'template_prices' => [
        'minimalist-elegant' => (int) env('APP_SEED_TEMPLATE_PRICE_MINIMALIST_ELEGANT', 149000),
        'floral-romantic' => (int) env('APP_SEED_TEMPLATE_PRICE_FLORAL_ROMANTIC', 0),
        'classic-luxury' => (int) env('APP_SEED_TEMPLATE_PRICE_CLASSIC_LUXURY', 249000),
        'traditional-javanese' => (int) env('APP_SEED_TEMPLATE_PRICE_TRADITIONAL_JAVANESE', 199000),
        'modern-contemporary' => (int) env('APP_SEED_TEMPLATE_PRICE_MODERN_CONTEMPORARY', 149000),
    ],

    'package_prices' => [
        'gratis' => (int) env('APP_SEED_PACKAGE_PRICE_GRATIS', 0),
        'essential' => (int) env('APP_SEED_PACKAGE_PRICE_ESSENTIAL', 149000),
        'signature' => (int) env('APP_SEED_PACKAGE_PRICE_SIGNATURE', 249000),
    ],
];
