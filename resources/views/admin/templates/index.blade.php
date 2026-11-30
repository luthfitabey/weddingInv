@extends('layouts.adminlte')
@section('title','Template')
@section('content')
@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif
<div class="row">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h3 class="card-title mb-0">Daftar Template</h3>
                <button class="btn btn-sm btn-admin" type="button" data-toggle="collapse" data-target="#templateForm">
                    <i class="fas fa-plus mr-1"></i>{{ $editing ? 'Edit Template' : 'Tambah' }}
                </button>
            </div>
            <div class="collapse {{ $editing ? 'show' : '' }}" id="templateForm">
                <form method="POST" action="{{ $editing ? route('admin.templates.update', $editing) : route('admin.templates.store') }}" enctype="multipart/form-data" class="card-body">
                    @csrf
                    @if($editing) @method('PUT') @endif
                    <div class="row">
                        <div class="col-md-6">
                            <label>Nama<input name="name" class="form-control" value="{{ old('name', $editing?->name) }}" required></label>
                        </div>
                        <div class="col-md-6">
                            <label>Slug<input name="slug" class="form-control" value="{{ old('slug', $editing?->slug) }}" placeholder="contoh-template" required></label>
                        </div>
                        <div class="col-md-6 mt-2">
                            <label>Registry Key<select name="registry_key" class="form-control" required>
                                @foreach(config('invitation_templates') as $key => $definition)
                                    <option value="{{ $key }}" @selected(old('registry_key', $editing?->registry_key) === $key)>{{ $definition['name'] }}</option>
                                @endforeach
                            </select></label>
                        </div>
                        <div class="col-md-6 mt-2">
                            <label>Kategori<select name="category_id" class="form-control">
                                <option value="" @selected(old('category_id', $editing?->category_id) === null)>Tanpa kategori</option>
                                @foreach($categories as $category)<option value="{{ $category->id }}" @selected((string) old('category_id', $editing?->category_id) === (string) $category->id)>{{ $category->name }}</option>@endforeach
                            </select></label>
                        </div>
                        <div class="col-md-4 mt-2">
                            <label>Jenis Acara<input name="event_type" class="form-control" value="{{ old('event_type', $editing?->event_type ?? 'Wedding') }}" required></label>
                        </div>
                        <div class="col-md-4 mt-2">
                            <label>Harga (Rupiah)<input name="price" type="number" min="0" class="form-control" value="{{ old('price', $editing?->price ?? 0) }}" required></label>
                        </div>
                        <div class="col-md-4 mt-2">
                            <label>Urutan<input name="sort_order" type="number" min="0" class="form-control" value="{{ old('sort_order', $editing?->sort_order ?? 0) }}"></label>
                        </div>
                        <div class="col-12 mt-2">
                            <label>Deskripsi<textarea name="description" class="form-control" rows="3">{{ old('description', $editing?->description) }}</textarea></label>
                            <label>Deskripsi Singkat<textarea name="short_description" class="form-control" rows="2">{{ old('short_description', $editing?->short_description) }}</textarea></label>
                        </div>
                        <div class="col-md-6 mt-2">
                            <label>Thumbnail (JPG/PNG/WebP, maks. 2 MB)<input name="thumbnail" type="file" class="form-control" accept=".jpg,.jpeg,.png,.webp"></label>
                            @if($editing?->thumbnail_path)<img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($editing->thumbnail_path) }}" alt="Thumbnail {{ $editing->name }}" class="img-thumbnail mt-1" style="max-height:70px">@endif
                        </div>
                        <div class="col-md-6 mt-2">
                            <label>Preview (JPG/PNG/WebP, maks. 4 MB)<input name="preview" type="file" class="form-control" accept=".jpg,.jpeg,.png,.webp"></label>
                        </div>
                        <div class="col-12 mt-3">
                            <label class="mr-3"><input type="checkbox" name="is_premium" value="1" @checked(old('is_premium', $editing?->is_premium ?? false))> Premium</label>
                            <label class="mr-3"><input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $editing?->is_featured ?? false))> Rekomendasi</label>
                            <label class="mr-3"><input type="checkbox" name="is_popular" value="1" @checked(old('is_popular', $editing?->is_popular ?? false))> Populer</label>
                            <label><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $editing?->is_active ?? true))> Aktif</label>
                        </div>
                    </div>
                    <button class="btn btn-admin mt-3" type="submit">Simpan</button>
                    @if($editing)<a class="btn btn-default mt-3" href="{{ route('admin.templates.index') }}">Batal</a>@endif
                </form>
            </div>
            <div class="card-body p-0">
                <table class="table table-striped mb-0">
                    <thead><tr><th>Nama</th><th>Kategori</th><th>Harga</th><th>Penjualan</th><th>Status</th><th>Aksi</th></tr></thead>
                    <tbody>
                    @forelse($templates as $template)
                        <tr>
                            <td>{{ $template->name }} @if($template->is_popular)<span class="badge badge-warning">Populer</span>@endif @if($template->is_featured)<span class="badge badge-info">Featured</span>@endif</td>
                            <td>{{ $template->category?->name ?: '-' }}</td>
                            <td>{{ \App\Support\Format::rupiah($template->price) }}</td>
                            <td>{{ $template->sales_count }}</td>
                            <td><span class="badge {{ $template->is_active ? 'badge-success' : 'badge-secondary' }}">{{ $template->is_active ? 'Aktif' : 'Arsip' }}</span></td>
                            <td>
                                <a class="btn btn-xs btn-outline-admin" href="{{ route('admin.templates.edit',$template) }}">Edit</a>
                                <a class="btn btn-xs btn-outline-admin" href="{{ route('public.template.preview',$template->registry_key) }}" target="_blank" rel="noopener">Preview</a>
                                <form class="d-inline" method="POST" action="{{ route('admin.templates.duplicate',$template) }}">@csrf<button class="btn btn-xs btn-outline-admin">Duplikat</button></form>
                                <form class="d-inline" method="POST" action="{{ route('admin.templates.archive',$template) }}">@csrf<button class="btn btn-xs btn-outline-admin">Arsip</button></form>
                                <form class="d-inline" method="POST" action="{{ route('admin.templates.destroy',$template) }}" onsubmit="return confirm('Hapus template?')">@csrf @method('DELETE')<button class="btn btn-xs btn-outline-admin">Hapus</button></form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center py-4">Belum ada template.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            <div class="card-footer">{{ $templates->links() }}</div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header"><h3 class="card-title">Kategori</h3></div>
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
                        <button class="btn btn-xs btn-admin">Simpan</button>
                        <button class="btn btn-xs btn-outline-danger" type="submit" form="delete-category-{{ $category->id }}">Hapus</button>
                    </form>
                    <form id="delete-category-{{ $category->id }}" method="POST" action="{{ route('admin.template-categories.destroy', $category) }}">@csrf @method('DELETE')</form>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection
