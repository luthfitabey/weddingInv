<?php

namespace App\Http\Controllers;

use App\Http\Requests\TemplateCategoryRequest;
use App\Http\Requests\TemplateRequest;
use App\Models\Template;
use App\Models\TemplateCategory;
use App\Services\DynamicTemplateRenderer;
use App\Services\DynamicTemplateService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class AdminTemplateController extends Controller
{
    public function index(Request $request): View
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

        return view('admin.templates.index', compact('templates', 'categories', 'editing', 'showForm'));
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

    public function preview(Template $template, DynamicTemplateService $dynamicTemplates, DynamicTemplateRenderer $renderer): View|RedirectResponse
    {
        if ($template->source_type !== 'dynamic') {
            return redirect()->route('public.template.preview', $template->registry_key);
        }

        $version = $template->currentVersion()->firstOrFail();

        return $renderer->render(
            $version,
            ['title' => $template->name, 'description' => $template->short_description, 'preview_mode' => true],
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
