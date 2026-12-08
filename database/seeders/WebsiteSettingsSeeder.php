<?php

namespace Database\Seeders;

use App\Models\Setting;
use App\Services\PublicCmsService;
use Illuminate\Database\Seeder;
use JsonException;

class WebsiteSettingsSeeder extends Seeder
{
    /**
     * @throws JsonException
     */
    public function run(): void
    {
        $brandName = (string) config('seeding.brand_name', "Elea's Invitation");
        $mailFromName = trim((string) config('mail.from.name')) ?: $brandName;
        $mailFromAddress = trim((string) config('mail.from.address'));
        if (! filter_var($mailFromAddress, FILTER_VALIDATE_EMAIL)) {
            $mailFromAddress = 'hello@example.com';
        }

        $settings = [
            'brand.name' => $brandName,
            'brand.contact_email' => '',
            'brand.whatsapp' => '',
            'brand.phone' => '',
            'brand.facebook' => '',
            'brand.instagram' => '',
            'brand.tiktok' => '',
            'brand.logo_path' => '',
            'brand.favicon_path' => '',
            'mail.from_name' => $mailFromName,
            'mail.from_address' => $mailFromAddress,
            'seo.default_title' => $brandName,
            'seo.default_description' => 'Undangan digital personal untuk hari istimewa.',
            'payment.enabled_methods' => json_encode([], JSON_THROW_ON_ERROR),
            'homepage.sections' => json_encode([
                'hero', 'stats', 'brand', 'management', 'features', 'templates', 'showcase',
                'how-to', 'pricing', 'portfolio', 'testimonials', 'faq', 'final-cta',
            ], JSON_THROW_ON_ERROR),
        ];

        foreach ($settings as $key => $value) {
            Setting::query()->firstOrCreate(['key' => $key], ['value' => $value]);
        }

        foreach ([
            'mail.from_name' => $mailFromName,
            'mail.from_address' => $mailFromAddress,
        ] as $key => $value) {
            Setting::query()->where('key', $key)
                ->where(fn ($query) => $query->whereNull('value')->orWhere('value', ''))
                ->update(['value' => $value]);
        }

        PublicCmsService::forgetCache();
    }
}
