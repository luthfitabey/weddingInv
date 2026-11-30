<?php

namespace Database\Seeders;

use App\Models\TemplateCategory;
use Illuminate\Database\Seeder;

class TemplateCategorySeeder extends Seeder
{
    private const CATEGORIES = [
        ['Elegant', 'elegant'],
        ['Romantis', 'romantis'],
        ['Premium', 'premium'],
        ['Tradisional', 'tradisional'],
        ['Modern', 'modern'],
        ['Pernikahan', 'pernikahan'],
        ['Lamaran', 'lamaran'],
        ['Ulang Tahun', 'ulang-tahun'],
        ['Anniversary', 'anniversary'],
        ['Khitan', 'khitan'],
        ['Aqiqah', 'aqiqah'],
        ['Wisuda', 'wisuda'],
        ['Korporat', 'korporat'],
        ['Acara Lainnya', 'acara-lainnya'],
    ];

    public function run(): void
    {
        foreach (self::CATEGORIES as $sortOrder => [$name, $slug]) {
            TemplateCategory::query()->firstOrCreate(
                ['slug' => $slug],
                ['name' => $name, 'is_active' => true, 'sort_order' => $sortOrder]
            );
        }
    }
}
