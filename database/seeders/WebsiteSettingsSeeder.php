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
        $brandName = (string) config('seeding.brand_name', "Elora's Invitation");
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
            'mail.from_name' => $brandName,
            'mail.from_address' => '',
            'seo.default_title' => $brandName,
            'seo.default_description' => 'Undangan digital personal untuk hari istimewa.',
            'payment.enabled_methods' => json_encode([], JSON_THROW_ON_ERROR),
            'homepage.sections' => json_encode([
                'hero', 'stats', 'features', 'templates', 'how-to',
                'pricing', 'portfolio', 'testimonials', 'faq',
            ], JSON_THROW_ON_ERROR),
        ];

        foreach ($settings as $key => $value) {
            Setting::query()->firstOrCreate(['key' => $key], ['value' => $value]);
        }

        PublicCmsService::forgetCache();
    }
}
