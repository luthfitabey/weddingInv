<?php

namespace App\Http\Controllers;

use App\Models\AdminActivityLog;
use App\Models\Banner;
use App\Models\ContactMessage;
use App\Models\Faq;
use App\Models\Page;
use App\Models\Portfolio;
use App\Models\Setting;
use App\Models\Testimonial;
use App\Services\PublicCmsService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminCmsController extends Controller
{
    private const RESOURCES = [
        'banners' => Banner::class,
        'faqs' => Faq::class,
        'portfolios' => Portfolio::class,
        'testimonials' => Testimonial::class,
        'pages' => Page::class,
        'contacts' => ContactMessage::class,
    ];

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'resource' => ['nullable', Rule::in(array_merge(array_keys(self::RESOURCES), ['homepage']))],
            'edit' => ['nullable', 'integer'],
        ]);
        $resource = $filters['resource'] ?? 'banners';
        $items = $resource === 'homepage'
            ? collect()
            : $this->query($resource)->latest()->paginate(20)->withQueryString();
        $editing = isset($filters['edit']) && $resource !== 'homepage'
            ? $this->query($resource)->findOrFail($filters['edit'])
            : null;

        return view('admin.cms.index', [
            'resource' => $resource,
            'items' => $items,
            'editing' => $editing,
            'resources' => array_merge(array_keys(self::RESOURCES), ['homepage']),
            'sections' => $this->homepageSections(),
        ]);
    }

    public function store(Request $request, string $resource): RedirectResponse
    {
        $model = $this->query($resource);
        if ($resource === 'contacts' || $resource === 'homepage') {
            abort(404);
        }

        $attributes = $this->validatedContent($request, $resource);
        $this->storeImage($request, $resource, $attributes);
        $model->create($attributes);
        PublicCmsService::forgetCache();

        return redirect()->route('admin.cms.index', ['resource' => $resource])->with('success', 'Konten berhasil ditambahkan.');
    }

    public function update(Request $request, string $resource, int $id): RedirectResponse
    {
        $model = $this->query($resource)->findOrFail($id);

        if ($resource === 'contacts') {
            $attributes = $request->validate(['status' => ['required', Rule::in(['new', 'read', 'replied', 'archived'])]]);
        } elseif ($resource === 'homepage') {
            abort(404);
        } else {
            $attributes = $this->validatedContent($request, $resource, $model);
            $this->storeImage($request, $resource, $attributes, $model);
        }

        $model->update($attributes);
        PublicCmsService::forgetCache();

        return redirect()->route('admin.cms.index', ['resource' => $resource])->with('success', 'Konten berhasil diperbarui.');
    }

    public function destroy(string $resource, int $id): RedirectResponse
    {
        if ($resource === 'contacts' || $resource === 'homepage') {
            abort(404);
        }
        $model = $this->query($resource)->findOrFail($id);
        $this->deleteImage($resource, $model);
        $model->delete();
        PublicCmsService::forgetCache();

        return back()->with('success', 'Konten berhasil dihapus.');
    }

    public function updateHomepage(Request $request): RedirectResponse
    {
        $allowed = ['hero', 'stats', 'features', 'templates', 'how-to', 'pricing', 'portfolio', 'testimonials', 'faq'];
        $attributes = $request->validate(['sections_text' => ['required', 'string', 'max:1000']]);
        $sections = array_values(array_filter(array_map('trim', preg_split('/\\R/', $attributes['sections_text']) ?: [])));
        Validator::make(['sections' => $sections], [
            'sections' => ['required', 'array', 'min:1', 'max:'.count($allowed)],
            'sections.*' => ['required', 'string', Rule::in($allowed), 'distinct'],
        ])->validate();
        Setting::query()->updateOrCreate(
            ['key' => 'homepage.sections'],
            ['value' => json_encode($sections, JSON_THROW_ON_ERROR)]
        );
        PublicCmsService::forgetCache();

        return back()->with('success', 'Urutan section homepage berhasil disimpan.');
    }

    public function previewPage(Page $page): View
    {
        return view('public.page', [
            'page' => $page,
            'isPublished' => false,
            'isPreview' => true,
            'legalTitle' => null,
        ]);
    }

    public function settings(): View
    {
        $settings = Setting::query()->whereIn('key', [
            'brand.name', 'brand.contact_email', 'brand.whatsapp', 'brand.phone',
            'brand.facebook', 'brand.instagram', 'brand.tiktok',
            'mail.from_name', 'mail.from_address',
            'seo.default_title', 'seo.default_description',
            'payment.enabled_methods', 'brand.logo_path', 'brand.favicon_path',
        ])->pluck('value', 'key')->all();
        $methods = json_decode($settings['payment.enabled_methods'] ?? '', true);

        return view('admin.settings.index', [
            'settings' => $settings,
            'enabledMethods' => is_array($methods) ? $methods : ['qris', 'va', 'ewallet', 'manual'],
            'midtransConfigured' => (string) config('services.midtrans.server_key') !== '',
        ]);
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $attributes = $request->validate([
            'brand_name' => ['required', Rule::in(["Elea's Invitation"])],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'whatsapp' => ['nullable', 'string', 'max:30'],
            'phone' => ['nullable', 'string', 'max:30'],
            'facebook' => ['nullable', 'url', 'max:255'],
            'instagram' => ['nullable', 'url', 'max:255'],
            'tiktok' => ['nullable', 'url', 'max:255'],
            'mail_from_name' => ['required', 'string', 'max:150'],
            'mail_from_address' => ['required', 'email', 'max:255'],
            'seo_title' => ['nullable', 'string', 'max:160'],
            'seo_description' => ['nullable', 'string', 'max:500'],
            'payment_methods' => ['required', 'array', 'min:1'],
            'payment_methods.*' => ['required', Rule::in(['qris', 'va', 'ewallet', 'manual']), 'distinct'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'favicon' => ['nullable', 'image', 'mimes:png', 'max:1024'],
        ]);
        $values = [
            'brand.name' => $attributes['brand_name'],
            'brand.contact_email' => $attributes['contact_email'] ?? '',
            'brand.whatsapp' => $attributes['whatsapp'] ?? '',
            'brand.phone' => $attributes['phone'] ?? '',
            'brand.facebook' => $attributes['facebook'] ?? '',
            'brand.instagram' => $attributes['instagram'] ?? '',
            'brand.tiktok' => $attributes['tiktok'] ?? '',
            'mail.from_name' => $attributes['mail_from_name'],
            'mail.from_address' => $attributes['mail_from_address'],
            'seo.default_title' => $attributes['seo_title'] ?? '',
            'seo.default_description' => $attributes['seo_description'] ?? '',
            'payment.enabled_methods' => json_encode(array_values($attributes['payment_methods']), JSON_THROW_ON_ERROR),
        ];

        foreach (['logo' => 'brand.logo_path', 'favicon' => 'brand.favicon_path'] as $fileField => $settingKey) {
            if ($request->hasFile($fileField)) {
                $oldPath = Setting::query()->where('key', $settingKey)->value('value');
                if ($oldPath) {
                    Storage::disk('public')->delete($oldPath);
                }
                $values[$settingKey] = $request->file($fileField)->store('brand', 'public');
            }
        }

        foreach ($values as $key => $value) {
            Setting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        }
        PublicCmsService::forgetCache();

        return back()->with('success', 'Pengaturan berhasil disimpan.');
    }

    public function audit(): View
    {
        return view('admin.audit.index', [
            'logs' => AdminActivityLog::query()->with(['actor', 'subjectUser'])->latest()->paginate(30),
        ]);
    }

    private function query(string $resource): Builder
    {
        $class = self::RESOURCES[$resource] ?? null;
        abort_unless($class, 404);

        return $class::query();
    }

    private function validatedContent(Request $request, string $resource, ?Model $model = null): array
    {
        $rules = match ($resource) {
            'banners' => [
                'title' => ['nullable', 'string', 'max:255'],
                'subtitle' => ['nullable', 'string', 'max:2000'],
                'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
                'cta_label' => ['nullable', 'string', 'max:100'],
                'cta_url' => ['nullable', 'string', 'max:255', 'regex:/^(?:https?:\\/\\/\\S+|\\/(?!\\/)\\S*)$/'],
                'sort_order' => ['required', 'integer', 'min:0'],
                'is_active' => ['sometimes', 'boolean'],
            ],
            'faqs' => [
                'question' => ['required', 'string', 'max:255'],
                'answer' => ['required', 'string', 'max:5000'],
                'sort_order' => ['required', 'integer', 'min:0'],
                'is_active' => ['sometimes', 'boolean'],
            ],
            'portfolios' => [
                'title' => ['required', 'string', 'max:255'],
                'event_type' => ['required', 'string', 'max:100'],
                'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
                'url' => ['nullable', 'url', 'max:255'],
                'sort_order' => ['required', 'integer', 'min:0'],
                'is_active' => ['sometimes', 'boolean'],
            ],
            'testimonials' => [
                'name' => ['required', 'string', 'max:255'],
                'role' => ['nullable', 'string', 'max:150'],
                'quote' => ['required', 'string', 'max:3000'],
                'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
                'sort_order' => ['required', 'integer', 'min:0'],
                'is_active' => ['sometimes', 'boolean'],
            ],
            'pages' => [
                'title' => ['required', 'string', 'max:255'],
                'slug' => ['required', 'string', 'max:255', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('pages', 'slug')->ignore($model)],
                'excerpt' => ['nullable', 'string', 'max:1000'],
                'content' => ['required', 'string', 'max:50000'],
                'meta_title' => ['nullable', 'string', 'max:160'],
                'meta_description' => ['nullable', 'string', 'max:500'],
                'is_published' => ['sometimes', 'boolean'],
            ],
            default => throw ValidationException::withMessages(['resource' => 'Jenis konten tidak didukung.']),
        };
        $attributes = $request->validate($rules);
        if (
            $resource === 'pages'
            && in_array($attributes['slug'], ['terms', 'privacy'], true)
            && $request->boolean('is_published')
            && trim($attributes['content']) === Page::LEGAL_DRAFT_PLACEHOLDER
        ) {
            throw ValidationException::withMessages([
                'content' => 'Ganti teks draf dengan dokumen yang telah ditinjau sebelum memublikasikannya.',
            ]);
        }
        if (in_array($resource, ['banners', 'portfolios', 'testimonials'], true)) {
            $attributes['is_active'] = $request->boolean('is_active');
        }
        if ($resource === 'pages') {
            $attributes['is_published'] = $request->boolean('is_published');
        }

        return $attributes;
    }

    private function storeImage(Request $request, string $resource, array &$attributes, ?Model $model = null): void
    {
        $fields = match ($resource) {
            'banners' => ['image' => 'image_path'],
            'portfolios' => ['image' => 'image_path'],
            'testimonials' => ['photo' => 'photo_path'],
            default => [],
        };
        foreach ($fields as $field => $column) {
            if ($request->hasFile($field)) {
                if ($model && $model->getAttribute($column)) {
                    Storage::disk('public')->delete($model->getAttribute($column));
                }
                $attributes[$column] = $request->file($field)->store('cms/'.$resource, 'public');
            }
            unset($attributes[$field]);
        }
    }

    private function deleteImage(string $resource, Model $model): void
    {
        $column = match ($resource) {
            'banners', 'portfolios' => 'image_path',
            'testimonials' => 'photo_path',
            default => null,
        };
        if ($column && $model->getAttribute($column)) {
            Storage::disk('public')->delete($model->getAttribute($column));
        }
    }

    private function homepageSections(): array
    {
        $value = Setting::query()->where('key', 'homepage.sections')->value('value');
        $sections = json_decode((string) $value, true);

        return is_array($sections) ? $sections : ['hero', 'stats', 'features', 'templates', 'how-to', 'pricing', 'portfolio', 'testimonials', 'faq'];
    }
}
