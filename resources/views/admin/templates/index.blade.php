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
                    <i class="fas fa-plus mr-1"></i>Tambah
                </button>
            </div>
            <div class="collapse" id="templateForm">
                <form method="POST" action="{{ route('admin.templates.store') }}" enctype="multipart/form-data" class="card-body">
                    @csrf
                    <div class="row">
                        <div class="col-md-6">
                            <label>Nama<input name="name" class="form-control" value="{{ old('name') }}" required></label>
                        </div>
                        <div class="col-md-6">
                            <label>Slug<input name="slug" class="form-control" value="{{ old('slug') }}" placeholder="contoh-template" required></label>
                        </div>
                        <div class="col-md-6 mt-2">
                            <label>Registry Key<select name="registry_key" class="form-control" required>
                                @foreach(config('invitation_templates') as $key => $definition)
                                    <option value="{{ $key }}">{{ $definition['name'] }}</option>
                                @endforeach
                            </select></label>
                        </div>
                        <div class="col-md-6 mt-2">
                            <label>Kategori<select name="category_id" class="form-control">
                                <option value="">Tanpa kategori</option>
                                @foreach($categories as $category)<option value="{{ $category->id }}">{{ $category->name }}</option>@endforeach
                            </select></label>
                        </div>
                        <div class="col-md-4 mt-2">
                            <label>Jenis Acara<input name="event_type" class="form-control" value="{{ old('event_type','Wedding') }}" required></label>
                        </div>
                        <div class="col-md-4 mt-2">
                            <label>Harga (Rupiah)<input name="price" type="number" min="0" class="form-control" value="{{ old('price',0) }}" required></label>
                        </div>
                        <div class="col-md-4 mt-2">
                            <label>Urutan<input name="sort_order" type="number" min="0" class="form-control" value="{{ old('sort_order',0) }}"></label>
                        </div>
                        <div class="col-12 mt-2">
                            <label>Deskripsi<textarea name="description" class="form-control" rows="3">{{ old('description') }}</textarea></label>
                        </div>
                        <div class="col-md-6 mt-2">
                            <label>Thumbnail (JPG/PNG/WebP, maks. 2 MB)<input name="thumbnail" type="file" class="form-control" accept=".jpg,.jpeg,.png,.webp"></label>
                        </div>
                        <div class="col-md-6 mt-2">
                            <label>Preview (JPG/PNG/WebP, maks. 4 MB)<input name="preview" type="file" class="form-control" accept=".jpg,.jpeg,.png,.webp"></label>
                        </div>
                        <div class="col-12 mt-3">
                            <label class="mr-3"><input type="checkbox" name="is_premium" value="1"> Premium</label>
                            <label class="mr-3"><input type="checkbox" name="is_featured" value="1"> Rekomendasi</label>
                            <label><input type="checkbox" name="is_active" value="1" checked> Aktif</label>
                        </div>
                    </div>
                    <button class="btn btn-admin mt-3" type="submit">Simpan</button>
                </form>
            </div>
            <div class="card-body p-0">
                <table class="table table-striped mb-0">
                    <thead><tr><th>Nama</th><th>Kategori</th><th>Harga</th><th>Status</th><th>Aksi</th></tr></thead>
                    <tbody>
                    @forelse($templates as $template)
                        <tr>
                            <td>{{ $template->name }}</td>
                            <td>{{ $template->category?->name ?: '-' }}</td>
                            <td>{{ \App\Support\Format::rupiah($template->price) }}</td>
                            <td><span class="badge {{ $template->is_active ? 'badge-success' : 'badge-secondary' }}">{{ $template->is_active ? 'Aktif' : 'Arsip' }}</span></td>
                            <td>
                                <form class="d-inline" method="POST" action="{{ route('admin.templates.duplicate',$template) }}">@csrf<button class="btn btn-xs btn-outline-admin">Duplikat</button></form>
                                <form class="d-inline" method="POST" action="{{ route('admin.templates.archive',$template) }}">@csrf<button class="btn btn-xs btn-outline-admin">Arsip</button></form>
                                <form class="d-inline" method="POST" action="{{ route('admin.templates.destroy',$template) }}" onsubmit="return confirm('Hapus template?')">@csrf @method('DELETE')<button class="btn btn-xs btn-outline-admin">Hapus</button></form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center py-4">Belum ada template.</td></tr>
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
                <button class="btn btn-admin btn-block mt-3" type="submit">Tambah Kategori</button>
            </form>
        </div>
    </div>
</div>
@endsection
