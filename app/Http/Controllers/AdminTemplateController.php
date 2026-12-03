<?php

namespace App\Http\Controllers;

use App\Http\Requests\TemplateCategoryRequest;
use App\Http\Requests\TemplateRequest;
use App\Models\Template;
use App\Models\TemplateCategory;
use App\Services\DynamicTemplateRenderer;
use App\Services\DynamicTemplateService;
use App\Services\InvitationRenderer;
use App\Services\TemplateVisualConfigurationService;
use Database\Factories\InvitationPreviewFactory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class AdminTemplateController extends Controller
{
    public function index(Request $request, TemplateVisualConfigurationService $visualConfigurations): View
    {
        $templates = Template::query()->with(['category', 'currentVersion'])
            ->withCount(['versions', 'invitations'])
            ->withCount(['orderItems as sales_count' => fn ($query) => $query->whereHas('order', fn ($order) => $order->where('status', 'paid'))])
            ->latest()->paginate(20);
        $categories = TemplateCategory::query()->orderBy('sort_order')->get();
        $editing = $request->query('edit')
            ? Template::query()->with(['currentVersion', 'versions'])->findOrFail($request->integer('edit'))
            : null;

        $showForm = $editing !== null || $request->boolean('create') || $request->session()->has('errors');
        $oldVisualConfig = $request->session()->getOldInput('visual_config');
        if (is_array($oldVisualConfig)) {
            $visualConfigJson = json_encode($oldVisualConfig, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        } elseif (is_string($oldVisualConfig)) {
            $visualConfigJson = $oldVisualConfig;
        } elseif ($editing) {
            $visualConfigJson = json_encode($visualConfigurations->configurationForTemplate($editing), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        } elseif ($request->session()->getOldInput('source_type') === 'dynamic') {
            $visualConfigJson = json_encode($visualConfigurations->dynamicDefault(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        } else {
            $registryKey = $request->session()->getOldInput('registry_key', 'minimalist-elegant');
            $visualConfigJson = json_encode(
                $visualConfigurations->configurationForRegistry((string) $registryKey),
                JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
            );
        }
        $dynamicVisualConfigJson = json_encode($visualConfigurations->dynamicDefault(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $registryVisualConfigs = collect(config('invitation_templates'))
            ->map(fn (array $definition): string => base64_encode(json_encode($definition['visual'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)))
            ->all();

        return view('admin.templates.index', compact(
            'templates',
            'categories',
            'editing',
            'showForm',
            'visualConfigJson',
            'dynamicVisualConfigJson',
            'registryVisualConfigs'
        ));
    }

    public function edit(Template $template): RedirectResponse
    {
        return redirect()->route('admin.templates.index', ['edit' => $template->id]);
    }

    public function store(TemplateRequest $request, DynamicTemplateService $dynamicTemplates): RedirectResponse
    {
        $data = $request->validated();
        $thumbnail = $data['thumbnail'] ?? null;
        $preview = $data['preview'] ?? null;
        $source = $data['source_blade'] ?? null;
        $components = $data['components'] ?? [];
        unset($data['thumbnail'], $data['preview'], $data['source_blade'], $data['components']);

        if ($data['source_type'] === 'dynamic') {
            $data['registry_key'] = null;
        }
        $data['is_active'] = $data['publication_status'] === 'published';
        $data['thumbnail_path'] = $thumbnail ? $this->storeImage($thumbnail, 'templates/thumbnails') : null;
        $data['preview_path'] = $preview ? $this->storeImage($preview, 'templates/previews') : null;

        try {
            $template = DB::transaction(function () use ($data, $source, $components, $dynamicTemplates, $request): Template {
                $template = Template::query()->create($data);
                if ($template->source_type === 'dynamic' && $source) {
                    $dynamicTemplates->createVersion(
                        $template,
                        $source->get(),
                        $components,
                        (int) $request->user()->id
                    );
                }

                return $template;
            });
        } catch (Throwable $exception) {
            Storage::disk('public')->delete(array_filter([$data['thumbnail_path'], $data['preview_path']]));
            throw $exception;
        }

        return redirect()->route('admin.templates.index', ['edit' => $template->id])
            ->with('success', 'Template berhasil ditambahkan. Periksa komponen yang terdeteksi sebelum dipublikasikan.');
    }

    public function update(TemplateRequest $request, Template $template, DynamicTemplateService $dynamicTemplates): RedirectResponse
    {
        $data = $request->validated();
        $thumbnail = $data['thumbnail'] ?? null;
        $preview = $data['preview'] ?? null;
        $source = $data['source_blade'] ?? null;
        $components = $data['components'] ?? [];
        unset($data['thumbnail'], $data['preview'], $data['source_blade'], $data['components']);

        if ($data['source_type'] === 'dynamic') {
            $data['registry_key'] = null;
        }
        $oldPaths = [];
        if ($thumbnail) {
            $oldPaths[] = $template->thumbnail_path;
            $data['thumbnail_path'] = $this->storeImage($thumbnail, 'templates/thumbnails');
        }
        if ($preview) {
            $oldPaths[] = $template->preview_path;
            $data['preview_path'] = $this->storeImage($preview, 'templates/previews');
        }
        $data['is_active'] = $data['publication_status'] === 'published';

        try {
            DB::transaction(function () use ($template, $data, $source, $components, $dynamicTemplates, $request): void {
                $template->update($data);
                if ($template->source_type === 'dynamic') {
                    $currentVersion = $template->currentVersion()->first();
                    if ($source) {
                        $sourceContents = $source->get();
                    } elseif ($currentVersion) {
                        if (! Storage::disk('local')->exists($currentVersion->source_path)) {
                            throw ValidationException::withMessages([
                                'source_blade' => 'Source versi aktif tidak ditemukan. Unggah ulang source template sebelum menyimpan.',
                            ]);
                        }
                        $sourceContents = Storage::disk('local')->get($currentVersion->source_path);
                    } else {
                        throw ValidationException::withMessages([
                            'source_blade' => 'Upload source .blade.php untuk membuat versi pertama template dinamis.',
                        ]);
                    }

                    $dynamicTemplates->createVersion(
                        $template,
                        $sourceContents,
                        $components,
                        (int) $request->user()->id
                    );
                }
            });
        } catch (Throwable $exception) {
            Storage::disk('public')->delete(array_filter([
                isset($data['thumbnail_path']) ? $data['thumbnail_path'] : null,
                isset($data['preview_path']) ? $data['preview_path'] : null,
            ]));
            throw $exception;
        }
        Storage::disk('public')->delete(array_filter($oldPaths));

        return redirect()->route('admin.templates.index', ['edit' => $template->id])
            ->with('success', 'Template berhasil diperbarui dan versi baru telah dibuat.');
    }

    public function duplicate(Template $template, DynamicTemplateService $dynamicTemplates, Request $request): RedirectResponse
    {
        $copy = $template->replicate();
        $copy->name = $template->name.' - Salinan';
        $baseSlug = $template->slug.'-salinan';
        $slug = $baseSlug;
        $suffix = 2;
        while (Template::query()->where('slug', $slug)->exists()) {
            $slug = $baseSlug.'-'.$suffix++;
        }
        $copy->slug = $slug;
        $copy->is_active = false;
        $copy->publication_status = 'draft';
        DB::transaction(function () use ($copy, $template, $dynamicTemplates, $request): void {
            $copy->save();
            if ($template->source_type === 'dynamic' && ($version = $template->currentVersion()->first())) {
                if (! Storage::disk('local')->exists($version->source_path)) {
                    throw ValidationException::withMessages([
                        'template' => 'Source versi aktif tidak ditemukan dan template tidak dapat diduplikasi.',
                    ]);
                }
                $dynamicTemplates->createVersion(
                    $copy,
                    Storage::disk('local')->get($version->source_path),
                    $version->components,
                    (int) $request->user()->id
                );
            }
        });

        return back()->with('success', 'Template berhasil diduplikasi.');
    }

    public function archive(Template $template): RedirectResponse
    {
        $template->update(['is_active' => false, 'publication_status' => 'inactive']);

        return back()->with('success', 'Template berhasil diarsipkan.');
    }

    public function publish(Template $template): RedirectResponse
    {
        if ($template->source_type === 'dynamic' && ! $template->currentVersion()->exists()) {
            throw ValidationException::withMessages([
                'template' => 'Template dinamis harus memiliki versi source sebelum dipublikasikan.',
            ]);
        }

        $template->update(['is_active' => true, 'publication_status' => 'published']);

        return back()->with('success', 'Template berhasil dipublikasikan.');
    }

    public function preview(
        Template $template,
        DynamicTemplateService $dynamicTemplates,
        DynamicTemplateRenderer $renderer,
        InvitationRenderer $invitationRenderer,
        TemplateVisualConfigurationService $visualConfigurations
    ): View|RedirectResponse {
        $visualSchema = $visualConfigurations->configurationForTemplate($template);
        $visualTheme = $visualConfigurations->defaultValues($visualSchema);
        if ($template->source_type !== 'dynamic') {
            return $invitationRenderer->render($template->registry_key, array_merge(
                InvitationPreviewFactory::make($template->registry_key),
                ['theme' => $visualTheme, 'visual_config' => $visualSchema]
            ));
        }

        $version = $template->currentVersion()->firstOrFail();

        return $renderer->render(
            $version,
            [
                'title' => $template->name,
                'description' => $template->short_description,
                'preview_mode' => true,
                'theme' => $visualTheme,
                'visual_config' => $visualSchema,
            ],
            $dynamicTemplates->defaultValues($version->components),
            0
        );
    }

    public function destroy(Template $template): RedirectResponse
    {
        if ($template->orderItems()->exists() || $template->invitations()->exists()) {
            throw ValidationException::withMessages(['template' => 'Template yang digunakan pada transaksi atau undangan tidak dapat dihapus. Nonaktifkan atau arsipkan template agar riwayat tetap utuh.']);
        }

        $sourcePaths = $template->versions()->pluck('source_path')->all();
        $template->delete();
        $this->deleteImageIfUnused($template->thumbnail_path);
        $this->deleteImageIfUnused($template->preview_path);
        Storage::disk('local')->delete($sourcePaths);

        return back()->with('success', 'Template berhasil dihapus.');
    }

    public function categoryStore(TemplateCategoryRequest $request): RedirectResponse
    {
        TemplateCategory::create($request->validated());

        return back()->with('success', 'Kategori berhasil ditambahkan.');
    }

    public function categoryUpdate(TemplateCategoryRequest $request, TemplateCategory $category): RedirectResponse
    {
        $category->update($request->validated());

        return back()->with('success', 'Kategori berhasil diperbarui.');
    }

    public function categoryDestroy(TemplateCategory $category): RedirectResponse
    {
        $category->delete();

        return back()->with('success', 'Kategori berhasil dihapus.');
    }

    private function storeImage($file, string $directory): string
    {
        return $file->store($directory, 'public');
    }

    private function deleteImageIfUnused(?string $path): void
    {
        if (! $path) {
            return;
        }

        $isReferenced = Template::query()
            ->where('thumbnail_path', $path)
            ->orWhere('preview_path', $path)
            ->exists();
        if (! $isReferenced) {
            Storage::disk('public')->delete($path);
        }
    }
}
