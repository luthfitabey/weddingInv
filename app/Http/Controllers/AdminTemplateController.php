<?php

namespace App\Http\Controllers;

use App\Http\Requests\TemplateCategoryRequest;
use App\Http\Requests\TemplateRequest;
use App\Models\Template;
use App\Models\TemplateCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminTemplateController extends Controller
{
    public function index(Request $request): View
    {
        $templates = Template::query()->with('category')
            ->withCount(['orderItems as sales_count' => fn ($query) => $query->whereHas('order', fn ($order) => $order->where('status', 'paid'))])
            ->latest()->paginate(20);
        $categories = TemplateCategory::query()->orderBy('sort_order')->get();
        $editing = $request->query('edit') ? Template::query()->findOrFail($request->integer('edit')) : null;

        return view('admin.templates.index', compact('templates', 'categories', 'editing'));
    }

    public function edit(Template $template): RedirectResponse
    {
        return redirect()->route('admin.templates.index', ['edit' => $template->id]);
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
        $baseSlug = $template->slug.'-salinan';
        $slug = $baseSlug;
        $suffix = 2;
        while (Template::query()->where('slug', $slug)->exists()) {
            $slug = $baseSlug.'-'.$suffix++;
        }
        $copy->slug = $slug;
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
        if ($template->orderItems()->exists()) {
            throw ValidationException::withMessages(['template' => 'Template yang tercatat pada transaksi tidak dapat dihapus. Nonaktifkan atau arsipkan template agar riwayat tetap utuh.']);
        }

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
