@extends('layouts.adminlte')
@section('title', 'Pengelolaan CMS')
@section('content')
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<div class="card"><div class="card-body d-flex flex-wrap gap-2">
    @foreach($resources as $key)<a class="btn {{ $resource === $key ? 'btn-admin' : 'btn-outline-admin' }}" href="{{ route('admin.cms.index', ['resource' => $key]) }}">{{ ucfirst($key === 'homepage' ? 'Homepage' : $key) }}</a>@endforeach
</div></div>

@if($resource === 'homepage')
    <div class="card"><div class="card-header"><h3 class="card-title">Urutan section homepage</h3></div><form method="POST" action="{{ route('admin.cms.homepage.update') }}" class="card-body">
        @csrf @method('PUT')
        <p>Atur urutan satu section per baris. Section yang tersedia: hero, brand, stats, features, templates, showcase, how-to, pricing, portfolio, testimonials, faq, final-cta.</p>
        <textarea class="form-control" rows="10" name="sections_text" required>{{ old('sections_text', implode("\n", $sections)) }}</textarea>
        <button class="btn btn-admin mt-3">Simpan urutan homepage</button>
    </form></div>
@elseif($resource !== 'contacts')
    @php($contentFormAction = $editing ? route('admin.cms.update', [$resource, $editing->id]) : route('admin.cms.store', $resource))
    <div class="card"><div class="card-header"><h3 class="card-title">{{ $editing ? 'Edit' : 'Tambah' }} {{ ucfirst($resource) }}</h3></div>
        <form method="POST" action="{{ $contentFormAction }}" enctype="multipart/form-data" class="card-body">
            @csrf @if($editing) @method('PUT') @endif
            @if($resource === 'banners')
                <div class="form-row"><div class="form-group col-md-6"><label>Judul/eyebrow</label><input class="form-control" name="title" value="{{ old('title', $editing?->title) }}"></div><div class="form-group col-md-6"><label>Subtitle hero</label><input class="form-control" name="subtitle" value="{{ old('subtitle', $editing?->subtitle) }}"></div><div class="form-group col-md-4"><label>Label CTA</label><input class="form-control" name="cta_label" value="{{ old('cta_label', $editing?->cta_label) }}"></div><div class="form-group col-md-4"><label>URL CTA (internal /path atau https://)</label><input class="form-control" name="cta_url" value="{{ old('cta_url', $editing?->cta_url) }}"></div><div class="form-group col-md-4"><label>Urutan</label><input type="number" min="0" class="form-control" name="sort_order" value="{{ old('sort_order', $editing?->sort_order ?? 0) }}" required></div><div class="form-group col-md-6"><label>Gambar JPG/PNG/WebP</label><input type="file" class="form-control" name="image" accept=".jpg,.jpeg,.png,.webp"></div></div>
                <label><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $editing?->is_active ?? true))> Aktif</label>
            @elseif($resource === 'faqs')
                <div class="form-group"><label>Pertanyaan</label><input class="form-control" name="question" value="{{ old('question', $editing?->question) }}" required></div><div class="form-group"><label>Jawaban</label><textarea class="form-control" rows="4" name="answer" required>{{ old('answer', $editing?->answer) }}</textarea></div><div class="form-group"><label>Urutan</label><input type="number" min="0" class="form-control" name="sort_order" value="{{ old('sort_order', $editing?->sort_order ?? 0) }}" required></div><label><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $editing?->is_active ?? true))> Aktif</label>
            @elseif($resource === 'portfolios')
                <div class="form-row"><div class="form-group col-md-6"><label>Judul</label><input class="form-control" name="title" value="{{ old('title', $editing?->title) }}" required></div><div class="form-group col-md-6"><label>Jenis acara</label><input class="form-control" name="event_type" value="{{ old('event_type', $editing?->event_type ?? 'Wedding') }}" required></div><div class="form-group col-md-6"><label>URL portofolio</label><input type="url" class="form-control" name="url" value="{{ old('url', $editing?->url) }}"></div><div class="form-group col-md-6"><label>Gambar JPG/PNG/WebP</label><input type="file" class="form-control" name="image" accept=".jpg,.jpeg,.png,.webp"></div><div class="form-group col-md-4"><label>Urutan</label><input type="number" min="0" class="form-control" name="sort_order" value="{{ old('sort_order', $editing?->sort_order ?? 0) }}" required></div></div><label><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $editing?->is_active ?? true))> Aktif</label>
            @elseif($resource === 'testimonials')
                <div class="form-row"><div class="form-group col-md-6"><label>Nama</label><input class="form-control" name="name" value="{{ old('name', $editing?->name) }}" required></div><div class="form-group col-md-6"><label>Peran</label><input class="form-control" name="role" value="{{ old('role', $editing?->role) }}"></div><div class="form-group col-12"><label>Kutipan</label><textarea class="form-control" rows="3" name="quote" required>{{ old('quote', $editing?->quote) }}</textarea></div><div class="form-group col-md-6"><label>Foto JPG/PNG/WebP</label><input type="file" class="form-control" name="photo" accept=".jpg,.jpeg,.png,.webp"></div><div class="form-group col-md-6"><label>Urutan</label><input type="number" min="0" class="form-control" name="sort_order" value="{{ old('sort_order', $editing?->sort_order ?? 0) }}" required></div></div><label><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $editing?->is_active ?? true))> Aktif</label>
            @elseif($resource === 'pages')
                <div class="form-row"><div class="form-group col-md-6"><label>Judul</label><input class="form-control" name="title" value="{{ old('title', $editing?->title) }}" required></div><div class="form-group col-md-6"><label>Slug</label><input class="form-control" name="slug" value="{{ old('slug', $editing?->slug) }}" required></div><div class="form-group col-12"><label>Ringkasan</label><textarea class="form-control" name="excerpt" rows="2">{{ old('excerpt', $editing?->excerpt) }}</textarea></div><div class="form-group col-12"><label>Isi (teks biasa; HTML akan di-escape)</label><textarea class="form-control" name="content" rows="8" required>{{ old('content', $editing?->content) }}</textarea></div><div class="form-group col-md-6"><label>SEO title</label><input class="form-control" name="meta_title" value="{{ old('meta_title', $editing?->meta_title) }}"></div><div class="form-group col-md-6"><label>SEO description</label><textarea class="form-control" name="meta_description">{{ old('meta_description', $editing?->meta_description) }}</textarea></div></div><label><input type="checkbox" name="is_published" value="1" @checked(old('is_published', $editing?->is_published ?? false))> Publikasikan</label>
            @endif
            <div class="mt-3"><button class="btn btn-admin">Simpan Konten</button>@if($editing)<a class="btn btn-default" href="{{ route('admin.cms.index', ['resource' => $resource]) }}">Batal</a>@endif</div>
        </form>
    </div>
@endif

<div class="card"><div class="card-header"><h3 class="card-title">Konten {{ ucfirst($resource) }}</h3></div><div class="card-body table-responsive">
    <table class="table table-striped"><thead><tr>
        @if($resource === 'contacts')<th>Nama</th><th>Email</th><th>Subjek</th><th>Pesan</th><th>Status</th><th>Aksi</th>
        @elseif($resource === 'banners')<th>Judul</th><th>Subtitle</th><th>Aktif</th><th>Urutan</th><th>Aksi</th>
        @elseif($resource === 'faqs')<th>Pertanyaan</th><th>Jawaban</th><th>Aktif</th><th>Urutan</th><th>Aksi</th>
        @elseif($resource === 'portfolios')<th>Judul</th><th>Jenis acara</th><th>Aktif</th><th>Urutan</th><th>Aksi</th>
        @elseif($resource === 'testimonials')<th>Nama</th><th>Kutipan</th><th>Aktif</th><th>Urutan</th><th>Aksi</th>
        @else<th>Judul</th><th>Slug</th><th>Publikasi</th><th>SEO</th><th>Aksi</th>@endif
    </tr></thead><tbody>
    @forelse($items as $item)
        @if($resource === 'contacts')
            <tr><td>{{ $item->name }}</td><td>{{ $item->email }}</td><td>{{ $item->subject }}</td><td>{{ \Illuminate\Support\Str::limit($item->message, 120) }}</td><td>{{ $item->status }}</td><td><form method="POST" action="{{ route('admin.cms.update', [$resource, $item->id]) }}" class="form-inline">@csrf @method('PUT')<select name="status" class="form-control form-control-sm">@foreach(['new','read','replied','archived'] as $status)<option value="{{ $status }}" @selected($item->status === $status)>{{ $status }}</option>@endforeach</select><button class="btn btn-xs btn-admin ml-1">Simpan</button></form></td></tr>
        @elseif($resource === 'banners')
            <tr><td>{{ $item->title }}</td><td>{{ $item->subtitle }}</td><td>{{ $item->is_active ? 'Ya' : 'Tidak' }}</td><td>{{ $item->sort_order }}</td><td>@if($item->image_path)<img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($item->image_path) }}" alt="" height="40">@endif <a class="btn btn-xs btn-outline-admin" href="{{ route('admin.cms.index', ['resource'=>$resource,'edit'=>$item->id]) }}">Edit</a> @include('admin.cms._delete', ['resource'=>$resource,'item'=>$item])</td></tr>
        @elseif($resource === 'faqs')
            <tr><td>{{ $item->question }}</td><td>{{ \Illuminate\Support\Str::limit($item->answer, 100) }}</td><td>{{ $item->is_active ? 'Ya' : 'Tidak' }}</td><td>{{ $item->sort_order }}</td><td><a class="btn btn-xs btn-outline-admin" href="{{ route('admin.cms.index', ['resource'=>$resource,'edit'=>$item->id]) }}">Edit</a> @include('admin.cms._delete', ['resource'=>$resource,'item'=>$item])</td></tr>
        @elseif($resource === 'portfolios')
            <tr><td>{{ $item->title }}</td><td>{{ $item->event_type }}</td><td>{{ $item->is_active ? 'Ya' : 'Tidak' }}</td><td>{{ $item->sort_order }}</td><td><a class="btn btn-xs btn-outline-admin" href="{{ route('admin.cms.index', ['resource'=>$resource,'edit'=>$item->id]) }}">Edit</a> @include('admin.cms._delete', ['resource'=>$resource,'item'=>$item])</td></tr>
        @elseif($resource === 'testimonials')
            <tr><td>{{ $item->name }}</td><td>{{ \Illuminate\Support\Str::limit($item->quote, 100) }}</td><td>{{ $item->is_active ? 'Ya' : 'Tidak' }}</td><td>{{ $item->sort_order }}</td><td><a class="btn btn-xs btn-outline-admin" href="{{ route('admin.cms.index', ['resource'=>$resource,'edit'=>$item->id]) }}">Edit</a> @include('admin.cms._delete', ['resource'=>$resource,'item'=>$item])</td></tr>
        @else
            <tr><td>{{ $item->title }}</td><td>{{ $item->slug }}</td><td>{{ $item->is_published ? 'Terbit' : 'Draf' }}</td><td>{{ $item->meta_title }}</td><td>@if($item->is_published)<a target="_blank" rel="noopener" class="btn btn-xs btn-outline-admin" href="{{ route('public.page', $item->slug) }}">Lihat</a>@else<a target="_blank" rel="noopener" class="btn btn-xs btn-outline-admin" href="{{ route('admin.cms.pages.preview', $item) }}">Preview</a>@endif <a class="btn btn-xs btn-outline-admin" href="{{ route('admin.cms.index', ['resource'=>$resource,'edit'=>$item->id]) }}">Edit</a> @include('admin.cms._delete', ['resource'=>$resource,'item'=>$item])</td></tr>
        @endif
    @empty<tr><td colspan="6" class="text-center">Belum ada data.</td></tr>@endforelse
    </tbody></table>
    @if(method_exists($items, 'links')){{ $items->links() }}@endif
</div></div>
@endsection
