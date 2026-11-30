<?php

namespace Database\Seeders;

use App\Models\Template;
use App\Models\TemplateCategory;
use Illuminate\Database\Seeder;

class InvitationTemplateSeeder extends Seeder
{
    private const TEMPLATES = [
        ['Minimalist Elegant', 'minimalist-elegant', 'elegant', 'Wedding', true, true],
        ['Floral Romantic', 'floral-romantic', 'romantis', 'Wedding', false, true],
        ['Classic Luxury', 'classic-luxury', 'premium', 'Wedding', true, true],
        ['Traditional Javanese', 'traditional-javanese', 'tradisional', 'Wedding', true, false],
        ['Modern Contemporary', 'modern-contemporary', 'modern', 'Wedding', true, false],
    ];

    public function run(): void
    {
        foreach (self::TEMPLATES as $sortOrder => [$name, $registryKey, $categorySlug, $eventType, $premium, $featured]) {
            $view = config("invitation_templates.{$registryKey}.view");
            $isRenderable = is_string($view) && view()->exists($view);
            $category = TemplateCategory::query()->where('slug', $categorySlug)->firstOrFail();

            $template = Template::query()->firstOrCreate(
                ['slug' => $registryKey],
                [
                    'category_id' => $category->id,
                    'name' => $name,
                    'registry_key' => $registryKey,
                    'event_type' => $eventType,
                    'description' => 'Desain undangan digital responsif dengan detail acara dan RSVP.',
                    'short_description' => 'Template undangan digital yang dapat disesuaikan.',
                    'price' => config("seeding.template_prices.{$registryKey}", 0),
                    'is_premium' => $premium,
                    'is_featured' => $featured,
                    'is_popular' => false,
                    'is_active' => $isRenderable,
                    'sort_order' => $sortOrder,
                ]
            );

            if (! $isRenderable && $template->is_active) {
                $template->forceFill(['is_active' => false])->save();
            }
        }
    }
}
