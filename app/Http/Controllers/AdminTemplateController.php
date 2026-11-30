<?php

namespace App\Http\Controllers;

use App\Http\Requests\TemplateCategoryRequest;
use App\Http\Requests\TemplateRequest;
use App\Models\Template;
use App\Models\TemplateCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class AdminTemplateController extends Controller
{
    public function index(): View
    {
        $templates = Template::query()->with('category')->latest()->paginate(20);
        $categories = TemplateCategory::query()->orderBy('sort_order')->get();

        return view('admin.templates.index', compact('templates', 'categories'));
    }

    public function store(TemplateRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['thumbnail_path'] = isset($data['thumbnail']) ? $this->storeImage($data['thumbnail'], 'templates/thumbnails') : null;
        $data['preview_path'] = isset($data['preview']) ? $this->storeImage($data['preview'], 'templates/previews') : null;
        unset($data['thumbnail'], $data['preview']);

        Template::create($data);

        return back()->with('success', 'Template berhasil ditambahkan.');
    }

    public function update(TemplateRequest $request, Template $template): RedirectResponse
    {
        $data = $request->validated();

        if (isset($data['thumbnail'])) {
            $this->deletePrivatePath($template->thumbnail_path);
            $data['thumbnail_path'] = $this->storeImage($data['thumbnail'], 'templates/thumbnails');
        }
        if (isset($data['preview'])) {
            $this->deletePrivatePath($template->preview_path);
            $data['preview_path'] = $this->storeImage($data['preview'], 'templates/previews');
        }
        unset($data['thumbnail'], $data['preview']);

        $template->update($data);

        return back()->with('success', 'Template berhasil diperbarui.');
    }

    public function duplicate(Template $template): RedirectResponse
    {
        $copy = $template->replicate();
        $copy->name = $template->name.' - Salinan';
        $copy->slug = $template->slug.'-salinan';
        $copy->is_active = false;
        $copy->save();

        return back()->with('success', 'Template berhasil diduplikasi.');
    }

    public function archive(Template $template): RedirectResponse
    {
        $template->update(['is_active' => false]);

        return back()->with('success', 'Template berhasil diarsipkan.');
    }

    public function destroy(Template $template): RedirectResponse
    {
        $this->deletePrivatePath($template->thumbnail_path);
        $this->deletePrivatePath($template->preview_path);
        $template->delete();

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

    private function deletePrivatePath(?string $path): void
    {
        if ($path) {
            Storage::disk('public')->delete($path);
        }
    }
}
