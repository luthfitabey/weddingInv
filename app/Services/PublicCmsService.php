<?php

namespace App\Services;

use App\Models\Banner;
use App\Models\Faq;
use App\Models\Package;
use App\Models\Page;
use App\Models\Portfolio;
use App\Models\Setting;
use App\Models\Template;
use App\Models\TemplateCategory;
use App\Models\Testimonial;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;

class PublicCmsService
{
    public const CACHE_KEY = 'public.cms.home.v2';

    public const SETTINGS_CACHE_KEY = 'public.cms.settings.v1';

    public function home(): array
    {
        $cached = Cache::remember(self::CACHE_KEY, now()->addHour(), function () {
            $setting = Setting::query()->where('key', 'homepage.sections')->first();
            $sections = $setting ? json_decode((string) $setting->value, true) : [
                'hero', 'stats', 'features', 'templates', 'how-to', 'pricing',
                'portfolio', 'testimonials', 'faq',
            ];

            $allowedSections = ['hero', 'stats', 'features', 'templates', 'how-to', 'pricing', 'portfolio', 'testimonials', 'faq'];
            $sections = array_values(array_filter(
                is_array($sections) ? $sections : [],
                fn ($section) => is_string($section) && in_array($section, $allowedSections, true)
            ));

            return json_encode([
                'banners' => Banner::query()->where('is_active', true)->orderBy('sort_order')->get(),
                'templates' => Template::query()->with('category')->where('is_active', true)
                    ->orderByDesc('is_featured')->orderBy('sort_order')->limit(8)->get(),
                'packages' => Package::query()->with('features')->where('is_active', true)
                    ->orderBy('sort_order')->get(),
                'portfolios' => Portfolio::query()->where('is_active', true)->orderBy('sort_order')->limit(8)->get(),
                'testimonials' => Testimonial::query()->where('is_active', true)->orderBy('sort_order')->limit(6)->get(),
                'faqs' => Faq::query()->where('is_active', true)->orderBy('sort_order')->limit(6)->get(),
                'sections' => $sections,
            ], JSON_THROW_ON_ERROR);
        });

        return (array) json_decode($cached, false, 512, JSON_THROW_ON_ERROR);
    }

    public function catalog(array $filters = []): LengthAwarePaginator
    {
        $query = Template::query()->with('category')->where('is_active', true);

        if (! empty($filters['search'])) {
            $search = trim((string) $filters['search']);
            $query->where(function ($builder) use ($search) {
                $builder->where('name', 'like', "%{$search}%")
                    ->orWhere('short_description', 'like', "%{$search}%");
            });
        }

        if (! empty($filters['category'])) {
            $query->whereHas('category', fn ($builder) => $builder->where('slug', $filters['category']));
        }

        if (($filters['price'] ?? '') === 'gratis') {
            $query->where('price', 0);
        } elseif (($filters['price'] ?? '') === 'premium') {
            $query->where('is_premium', true);
        }

        if (! empty($filters['event_type'])) {
            $query->where('event_type', $filters['event_type']);
        }

        $sort = $filters['sort'] ?? 'terbaru';
        match ($sort) {
            'terpopuler' => $query->orderByDesc('is_popular')->orderByDesc('is_featured')->orderByDesc('sort_order'),
            'harga-rendah' => $query->orderBy('price'),
            'harga-tinggi' => $query->orderByDesc('price'),
            default => $query->latest(),
        };

        return $query->paginate(12)->withQueryString();
    }

    public function categories()
    {
        return TemplateCategory::query()->where('is_active', true)->orderBy('sort_order')->get();
    }

    public function template(string $slug): ?Template
    {
        return Template::query()->with('category')->where('slug', $slug)->where('is_active', true)->first();
    }

    public function page(string $slug, bool $includeUnpublished = false): ?Page
    {
        $query = Page::query()->where('slug', $slug);

        if (! $includeUnpublished) {
            $query->where('is_published', true);
        }

        return $query->first();
    }

    public function packages()
    {
        return Package::query()->with('features')->where('is_active', true)->orderBy('sort_order')->get();
    }

    public function portfolios()
    {
        return Portfolio::query()->where('is_active', true)->orderBy('sort_order')->paginate(12);
    }

    public function faqs()
    {
        return Faq::query()->where('is_active', true)->orderBy('sort_order')->get();
    }

    public function settings(): array
    {
        return Cache::remember(self::SETTINGS_CACHE_KEY, now()->addHour(), fn () => Setting::query()
            ->whereIn('key', [
                'brand.name', 'brand.contact_email', 'brand.whatsapp', 'brand.phone',
                'brand.facebook', 'brand.instagram', 'brand.tiktok',
                'brand.logo_path', 'brand.favicon_path',
                'seo.default_title', 'seo.default_description',
            ])
            ->pluck('value', 'key')
            ->all());
    }

    public static function forgetCache(): void
    {
        Cache::forget(self::CACHE_KEY);
        Cache::forget(self::SETTINGS_CACHE_KEY);
    }
}
