@extends('layouts.adminlte')
@section('title', 'Template')
@section('content')
@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif
@if($errors->any())
    <div class="alert alert-danger" role="alert">
        <strong>Template belum tersimpan.</strong>
        <ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif
<div class="row">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-title mb-0">Daftar Template</h3>
                <a class="btn btn-sm btn-admin" href="{{ route('admin.templates.index', ['create' => 1]) }}">
                    <i class="fas fa-plus mr-1"></i>{{ $editing ? 'Edit Template' : 'Tambah Template' }}
                </a>
            </div>
            <div class="collapse {{ $showForm ? 'show' : '' }}" id="templateForm">
                <form method="POST" action="{{ $editing ? route('admin.templates.update', $editing) : route('admin.templates.store') }}" enctype="multipart/form-data" class="card-body">
                    @csrf
                    @if($editing) @method('PUT') @endif
                    <div class="row">
                        <div class="col-md-6">
                            <label>Sumber desain
                                <select id="templateSourceType" name="source_type" class="form-control" data-dynamic-visual-config="{{ base64_encode($dynamicVisualConfigJson) }}">
                                    <option value="registry" @selected(old('source_type', $editing?->source_type ?? 'registry') === 'registry')>Template bawaan</option>
                                    <option value="dynamic" @selected(old('source_type', $editing?->source_type) === 'dynamic')>Upload .blade.php (markup aman)</option>
                                </select>
                            </label>
                        </div>
                        <div class="col-md-6">
                            <label>Status publikasi
                                <select id="templatePublicationStatus" name="publication_status" class="form-control" required>
                                    @php($defaultStatus = $editing?->publication_status ?? (old('source_type', 'registry') === 'dynamic' ? 'draft' : 'published'))
                                    @foreach(['draft' => 'Draft', 'published' => 'Dipublikasikan', 'inactive' => 'Nonaktif'] as $status => $label)
                                        <option value="{{ $status }}" @selected(old('publication_status', $defaultStatus) === $status)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </label>
                        </div>
                        <div class="col-md-6">
                            <label>Nama<input name="name" class="form-control" value="{{ old('name', $editing?->name) }}" required></label>
                        </div>
                        <div class="col-md-6">
                            <label>Slug<input name="slug" class="form-control" value="{{ old('slug', $editing?->slug) }}" placeholder="contoh-template" required></label>
                        </div>
                        <div class="col-md-6 mt-2" id="registryTemplateFields">
                            <label>Registry Key<select id="registryKey" name="registry_key" class="form-control">
                                @foreach(config('invitation_templates') as $key => $definition)
                                    <option value="{{ $key }}" data-visual-config="{{ $registryVisualConfigs[$key] }}" @selected(old('registry_key', $editing?->registry_key) === $key)>{{ $definition['name'] }}</option>
                                @endforeach
                            </select></label>
                        </div>
                        <div class="col-12 mt-2 d-none" id="dynamicTemplateFields">
                            <label>Source template (.blade.php, maks. 512 KB)
                                <input name="source_blade" type="file" class="form-control" accept=".blade.php">
                            </label>
                            <small class="form-text text-muted">Gunakan markup statis dan deklarasi <code>&lt;x-invitation-field ... /&gt;</code>. PHP, directive Blade, script, form, dan event handler ditolak. Source tidak dieksekusi sebagai Blade.</small>
                            @if($editing?->currentVersion)
                                <p class="small mt-2 mb-0">Versi aktif: v{{ $editing->currentVersion->version }} · Source disimpan di private storage.</p>
                            @endif
                        </div>
                        <div class="col-md-6 mt-2">
                            <label>Kategori<select name="category_id" class="form-control">
                                <option value="" @selected(old('category_id', $editing?->category_id) === null)>Tanpa kategori</option>
                                @foreach($categories as $category)
                                    <option value="{{ $category->id }}" @selected((string) old('category_id', $editing?->category_id) === (string) $category->id)>{{ $category->name }}</option>
                                @endforeach
                            </select></label>
                        </div>
                        <div class="col-md-4 mt-2">
                            <label>Jenis Acara<input name="event_type" class="form-control" value="{{ old('event_type', $editing?->event_type ?? 'Wedding') }}" required></label>
                        </div>
                        <div class="col-md-4 mt-2">
                            <label>Harga (Rupiah)<input name="price" type="number" min="0" class="form-control" value="{{ old('price', $editing?->price ?? 0) }}" required></label>
                        </div>
                        <div class="col-md-4 mt-2">
                            <label>Kuota penggunaan (jumlah undangan)<input name="usage_quota" type="number" min="1" max="10000" class="form-control" value="{{ old('usage_quota', $editing?->usage_quota ?? 1) }}" required></label>
                        </div>
                        <div class="col-md-4 mt-2">
                            <label>Urutan<input name="sort_order" type="number" min="0" class="form-control" value="{{ old('sort_order', $editing?->sort_order ?? 0) }}"></label>
                        </div>
                        <div class="col-12 mt-2">
                            <label>Deskripsi<textarea name="description" class="form-control" rows="3">{{ old('description', $editing?->description) }}</textarea></label>
                            <label>Deskripsi Singkat<textarea name="short_description" class="form-control" rows="2">{{ old('short_description', $editing?->short_description) }}</textarea></label>
                        </div>
                        <div class="col-12 mt-3">
                            <label for="visualConfigEditor">Konfigurasi visual template (JSON)</label>
                            <textarea id="visualConfigEditor" name="visual_config" class="form-control font-monospace" rows="18" required>{{ $visualConfigJson }}</textarea>
                            <small class="form-text text-muted">Atur hanya key visual yang didukung aplikasi: warna, font, layout cover, dekorasi, section bersama, dan urutannya. Opsi ini tidak menerima CSS/HTML; template dinamis mendukung warna dan tipografi tanpa section ordering.</small>
                        </div>
                        <div class="col-md-6 mt-2">
                            <label>Thumbnail (JPG/PNG/WebP, maks. 2 MB)<input name="thumbnail" type="file" class="form-control" accept=".jpg,.jpeg,.png,.webp"></label>
                            @if($editing?->thumbnail_path)<img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($editing->thumbnail_path) }}" alt="Thumbnail {{ $editing->name }}" class="img-thumbnail mt-1" style="max-height:70px">@endif
                        </div>
                        <div class="col-md-6 mt-2">
                            <label>Preview (JPG/PNG/WebP, maks. 4 MB)<input name="preview" type="file" class="form-control" accept=".jpg,.jpeg,.png,.webp"></label>
                            @if($editing?->preview_path)<img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($editing->preview_path) }}" alt="Preview {{ $editing->name }}" class="img-thumbnail mt-1" style="max-height:70px">@endif
                        </div>
                        <div class="col-12 mt-3">
                            <label class="mr-3"><input type="checkbox" name="is_premium" value="1" @checked(old('is_premium', $editing?->is_premium ?? false))> Premium</label>
                            <label class="mr-3"><input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $editing?->is_featured ?? false))> Rekomendasi</label>
                            <label><input type="checkbox" name="is_popular" value="1" @checked(old('is_popular', $editing?->is_popular ?? false))> Populer</label>
                        </div>
                        @if($editing?->source_type === 'dynamic' && $editing->currentVersion)
                            <div class="col-12 mt-4">
                                <h4>Editable Components · v{{ $editing->currentVersion->version }}</h4>
                                <p class="text-muted">Perubahan konfigurasi membuat versi baru dan tidak mengubah undangan yang sudah dibuat.</p>
                                @foreach($editing->currentVersion->components as $component)
                                    <fieldset class="border rounded p-2 mb-2">
                                        <legend class="w-auto px-1 h6">{{ $component['key'] }} <small class="text-muted">({{ $component['type'] }})</small></legend>
                                        <div class="row align-items-end">
                                            <div class="col-md-6"><label>Label<input class="form-control" name="components[{{ $component['key'] }}][label]" value="{{ old('components.'.$component['key'].'.label', $component['label']) }}" maxlength="150" required></label></div>
                                            <div class="col-md-2"><label>Urutan<input class="form-control" type="number" min="0" name="components[{{ $component['key'] }}][order]" value="{{ old('components.'.$component['key'].'.order', $component['order']) }}" required></label></div>
                                            @foreach(['required' => 'Wajib', 'editable' => 'Dapat diedit user', 'active' => 'Aktif'] as $key => $label)
                                                <div class="col-md-{{ $key === 'editable' ? '2' : '1' }}">
                                                    <input type="hidden" name="components[{{ $component['key'] }}][{{ $key }}]" value="0">
                                                    <label><input type="checkbox" name="components[{{ $component['key'] }}][{{ $key }}]" value="1" @checked(old('components.'.$component['key'].'.'.$key, $component[$key]))> {{ $label }}</label>
                                                </div>
                                            @endforeach
                                        </div>
                                    </fieldset>
                                @endforeach
                            </div>
                        @endif
                    </div>
                    <button class="btn btn-admin mt-3" type="submit">Simpan</button>
                    @if($editing)<a class="btn btn-default mt-3" href="{{ route('admin.templates.index') }}">Batal</a>@endif
                </form>
            </div>
            <div class="card-body p-0">
                <table class="table table-striped mb-0">
                    <thead><tr><th>Nama</th><th>Kategori</th><th>Sumber / Versi</th><th>Komponen</th><th>Harga</th><th>Penjualan</th><th>Status</th><th>Aksi</th></tr></thead>
                    <tbody>
                    @forelse($templates as $template)
                        <tr>
                            <td>
                                @if($template->thumbnail_path)
                                    <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($template->thumbnail_path) }}" alt="Thumbnail {{ $template->name }}" class="img-thumbnail mr-2" style="width:64px;height:48px;object-fit:cover">
                                @endif
                                {{ $template->name }} @if($template->is_popular)<span class="badge badge-warning">Populer</span>@endif @if($template->is_featured)<span class="badge badge-info">Featured</span>@endif
                            </td>
                            <td>{{ $template->category?->name ?: '-' }}</td>
                            <td>{{ $template->source_type === 'dynamic' ? 'Upload' : 'Registry' }}{{ $template->currentVersion ? ' · v'.$template->currentVersion->version : '' }}</td>
                            <td>{{ count($template->currentVersion?->components ?? []) }}</td>
                            <td>{{ \App\Support\Format::rupiah($template->price) }}</td>
                            <td>{{ $template->sales_count }}</td>
                            <td><span class="badge {{ $template->publication_status === 'published' ? 'badge-success' : ($template->publication_status === 'draft' ? 'badge-warning' : 'badge-secondary') }}">{{ ucfirst($template->publication_status) }}</span></td>
                            <td>
                                <a class="btn btn-xs btn-outline-admin" href="{{ route('admin.templates.edit', $template) }}">Edit</a>
                                @if($template->source_type === 'dynamic')
                                    <a class="btn btn-xs btn-outline-admin" href="{{ $template->is_active ? route('public.template.dynamic-preview', $template->slug) : route('admin.templates.preview', $template) }}" target="_blank" rel="noopener">Preview</a>
                                @elseif($template->registry_key && array_key_exists($template->registry_key, config('invitation_templates', [])))
                                    <a class="btn btn-xs btn-outline-admin" href="{{ route('admin.templates.preview', $template) }}" target="_blank" rel="noopener">Preview</a>
                                @endif
                                <form class="d-inline" method="POST" action="{{ route('admin.templates.duplicate', $template) }}">@csrf<button class="btn btn-xs btn-outline-admin" type="submit">Duplikat</button></form>
                                @if($template->publication_status !== 'published')
                                    <form class="d-inline" method="POST" action="{{ route('admin.templates.publish', $template) }}">@csrf<button class="btn btn-xs btn-outline-success" type="submit">Publikasikan</button></form>
                                @else
                                    <form class="d-inline" method="POST" action="{{ route('admin.templates.archive', $template) }}">@csrf<button class="btn btn-xs btn-outline-admin" type="submit">Nonaktifkan</button></form>
                                @endif
                                <form class="d-inline" method="POST" action="{{ route('admin.templates.destroy', $template) }}" onsubmit="return confirm('Hapus template?')">@csrf @method('DELETE')<button class="btn btn-xs btn-outline-danger" type="submit">Hapus</button></form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center py-4">Belum ada template.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="card-footer">{{ $templates->links() }}</div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header" id="categoryForm"><h3 class="card-title">Kategori</h3></div>
            <form method="POST" action="{{ route('admin.template-categories.store') }}" class="card-body">
                @csrf
                <label>Nama<input name="name" class="form-control" required></label>
                <label class="mt-2">Slug<input name="slug" class="form-control" placeholder="elegant" required></label>
                <label class="mt-2">Urutan<input name="sort_order" type="number" min="0" class="form-control" value="0"></label>
                <label class="mt-2"><input type="checkbox" name="is_active" value="1" checked> Aktif</label>
                <button class="btn btn-admin btn-block mt-3" type="submit">Tambah Kategori</button>
            </form>
            <div class="card-body pt-0">
                @foreach($categories as $category)
                    <form method="POST" action="{{ route('admin.template-categories.update', $category) }}" class="border-top pt-2 mb-2">
                        @csrf @method('PUT')
                        <input name="name" class="form-control mb-1" value="{{ $category->name }}" required>
                        <input name="slug" class="form-control mb-1" value="{{ $category->slug }}" required>
                        <input name="sort_order" type="number" min="0" class="form-control mb-1" value="{{ $category->sort_order }}">
                        <label><input type="checkbox" name="is_active" value="1" @checked($category->is_active)> Aktif</label>
                        <button class="btn btn-xs btn-admin" type="submit">Simpan</button>
                        <button class="btn btn-xs btn-outline-danger" type="submit" form="delete-category-{{ $category->id }}">Hapus</button>
                    </form>
                    <form id="delete-category-{{ $category->id }}" method="POST" action="{{ route('admin.template-categories.destroy', $category) }}">@csrf @method('DELETE')</form>
                @endforeach
            </div>
        </div>
    </div>
</div>
@push('scripts')
<script>
(() => {
    const sourceType = document.getElementById('templateSourceType');
    const registryFields = document.getElementById('registryTemplateFields');
    const registryKey = document.getElementById('registryKey');
    const dynamicFields = document.getElementById('dynamicTemplateFields');
    const sourceFile = document.querySelector('[name="source_blade"]');
    const publicationStatus = document.getElementById('templatePublicationStatus');
    const visualConfig = document.getElementById('visualConfigEditor');
    const initialSourceType = sourceType.value;
    let automaticVisualConfig = visualConfig.value;

    const selectedVisualConfig = () => sourceType.value === 'dynamic'
        ? sourceType.dataset.dynamicVisualConfig
        : registryKey.selectedOptions[0]?.dataset.visualConfig;

    const updateVisualConfig = () => {
        if (visualConfig.value !== automaticVisualConfig) return;
        const encoded = selectedVisualConfig();
        if (!encoded) return;
        visualConfig.value = atob(encoded);
        automaticVisualConfig = visualConfig.value;
    };

    const updateSourceFields = () => {
        const dynamic = sourceType.value === 'dynamic';
        registryFields.classList.toggle('d-none', dynamic);
        dynamicFields.classList.toggle('d-none', !dynamic);
        registryKey.required = !dynamic;
        if (sourceFile) sourceFile.required = dynamic && {{ $editing?->source_type === 'dynamic' ? 'false' : 'true' }};
    };

    sourceType.addEventListener('change', () => {
        if (!{{ $editing ? 'true' : 'false' }}) {
            publicationStatus.value = sourceType.value === 'dynamic' ? 'draft' : 'published';
        } else if (initialSourceType !== sourceType.value && sourceType.value === 'dynamic') {
            publicationStatus.value = 'draft';
        }
        updateVisualConfig();
        updateSourceFields();
    });
    registryKey.addEventListener('change', updateVisualConfig);
    updateSourceFields();
})();
</script>
@endpush
@endsection
