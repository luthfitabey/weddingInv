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
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;

class PublicCmsService
{
    public const CACHE_KEY = 'public.cms.home.v4';

    public const SETTINGS_CACHE_KEY = 'public.cms.settings.v1';

    /**
     * Default urutan section homepage mengikuti user journey:
     * hero → social proof → management → features → templates → showcase →
     * how-to → pricing → portfolio → testimonials → faq → final-cta.
     */
    private const DEFAULT_HOME_SECTIONS = [
        'hero', 'stats', 'brand', 'management', 'features', 'templates', 'showcase',
        'how-to', 'pricing', 'portfolio', 'testimonials', 'faq', 'final-cta',
    ];

    private const LEGACY_DEFAULT_HOME_SECTIONS = [
        'hero', 'stats', 'features', 'templates', 'how-to', 'pricing',
        'portfolio', 'testimonials', 'faq',
    ];

    private const PREVIOUS_DEFAULT_HOME_SECTIONS = [
        'hero', 'brand', 'management', 'stats', 'features', 'templates', 'showcase',
        'how-to', 'pricing', 'portfolio', 'testimonials', 'faq', 'final-cta',
    ];

    /**
     * Daftar section yang boleh dipakai pada konfigurasi homepage.
     * Dipakai bersama oleh normalizer dan validasi admin agar tidak keluar jalur.
     */
    public static function allowedHomeSections(): array
    {
        return self::DEFAULT_HOME_SECTIONS;
    }

    public function home(): array
    {
        $cached = Cache::remember(self::CACHE_KEY, now()->addHour(), function () {
            $setting = Setting::query()->where('key', 'homepage.sections')->first();
            $storedSections = $setting ? json_decode((string) $setting->value, true) : null;
            $sections = self::normalizeHomepageSections(is_array($storedSections) ? $storedSections : null);

            return json_encode([
                'banners' => Banner::query()->where('is_active', true)->orderBy('sort_order')->get(),
                'templates' => Template::query()->with(['category', 'currentVersion'])->where('is_active', true)
                    ->where('publication_status', 'published')
                    ->orderByDesc('is_featured')->orderBy('sort_order')->limit(8)->get(),
                'categories' => TemplateCategory::query()->where('is_active', true)->orderBy('sort_order')->get(),
                'packages' => Package::query()->with('features')->where('is_active', true)
                    ->orderBy('sort_order')->get(),
                'portfolios' => Portfolio::query()->where('is_active', true)->orderBy('sort_order')->limit(8)->get(),
                'testimonials' => Testimonial::query()->where('is_active', true)->orderBy('sort_order')->limit(6)->get(),
                'faqs' => Faq::query()->where('is_active', true)->orderBy('sort_order')->limit(6)->get(),
                'registeredCustomersCount' => User::whereHas('roles', fn ($q) => $q->where('name', 'user'))->where('is_active', true)->count(),
                'availableTemplatesCount' => Template::where('is_active', true)->where('publication_status', 'published')->count(),
                'sections' => $sections,
            ], JSON_THROW_ON_ERROR);
        });

        return (array) json_decode($cached, false, 512, JSON_THROW_ON_ERROR);
    }

    public static function normalizeHomepageSections(?array $sections): array
    {
        if ($sections === null) {
            return self::DEFAULT_HOME_SECTIONS;
        }

        $allowedSections = self::DEFAULT_HOME_SECTIONS;
        $sections = array_values(array_filter(
            $sections,
            fn ($section) => is_string($section) && in_array($section, $allowedSections, true)
        ));

        return match (true) {
            $sections === self::LEGACY_DEFAULT_HOME_SECTIONS,
            $sections === self::PREVIOUS_DEFAULT_HOME_SECTIONS => self::DEFAULT_HOME_SECTIONS,
            default => $sections,
        };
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
