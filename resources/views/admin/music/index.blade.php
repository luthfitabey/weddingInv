@extends('layouts.adminlte')
@section('title', 'Perpustakaan Musik')
@section('content')
@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif
@if($errors->any())
    <div class="alert alert-danger" role="alert">
        <p class="mb-1">Periksa kembali data musik:</p>
        <ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h3 class="card-title mb-0">Kelola musik</h3>
        <button class="btn btn-sm btn-admin" type="button" data-toggle="collapse" data-target="#musicForm" aria-expanded="{{ $editing || request()->boolean('create') ? 'true' : 'false' }}">
            <i class="fas fa-plus mr-1"></i>{{ $editing ? 'Edit Musik' : 'Tambah Musik' }}
        </button>
    </div>
    <div class="collapse {{ $editing || request()->boolean('create') ? 'show' : '' }}" id="musicForm">
        <form method="POST" action="{{ $editing ? route('admin.music.update', $editing) : route('admin.music.store') }}" enctype="multipart/form-data" class="card-body">
            @csrf
            @if($editing) @method('PUT') @endif
            <div class="form-row">
                <div class="form-group col-md-6"><label for="music-title">Judul</label><input id="music-title" name="title" class="form-control" value="{{ old('title', $editing?->title) }}" maxlength="150" required></div>
                <div class="form-group col-md-6"><label for="music-artist">Artis / pencipta</label><input id="music-artist" name="artist" class="form-control" value="{{ old('artist', $editing?->artist) }}" maxlength="150" required></div>
                <div class="form-group col-md-4"><label for="music-category">Kategori / suasana</label><input id="music-category" name="category" class="form-control" value="{{ old('category', $editing?->category) }}" maxlength="100" required></div>
                <div class="form-group col-md-4"><label for="music-duration">Durasi (detik, opsional)</label><input id="music-duration" name="duration_seconds" type="number" min="1" max="86400" class="form-control" value="{{ old('duration_seconds', $editing?->duration_seconds) }}"></div>
                <div class="form-group col-md-4"><label for="music-sort">Urutan</label><input id="music-sort" name="sort_order" type="number" min="0" class="form-control" value="{{ old('sort_order', $editing?->sort_order ?? 0) }}" required></div>
                <div class="form-group col-md-6">
                    <label for="music-audio">File audio (MP3, OGG, WAV; maks. 20 MB) @if(!$editing)<span class="text-danger">*</span>@endif</label>
                    <input id="music-audio" name="audio" type="file" class="form-control-file" accept=".mp3,.ogg,.wav,audio/mpeg,audio/ogg,audio/wav">
                    @if($editing)<small class="form-text text-muted">Kosongkan untuk tetap menggunakan file saat ini.</small>@endif
                </div>
                <div class="form-group col-md-6"><label for="music-cover">Cover (JPG, PNG, WebP; maks. 2 MB)</label><input id="music-cover" name="cover" type="file" class="form-control-file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"></div>
                <div class="form-group col-12"><label for="music-description">Deskripsi</label><textarea id="music-description" name="description" class="form-control" rows="2" maxlength="2000">{{ old('description', $editing?->description) }}</textarea></div>
                <div class="form-group col-md-6"><label for="music-license">Lisensi / dasar penggunaan</label><input id="music-license" name="license_name" class="form-control" value="{{ old('license_name', $editing?->license_name) }}" maxlength="255" required><small class="form-text text-muted">Contoh: karya sendiri atau nama lisensi yang mengizinkan penggunaan.</small></div>
                <div class="form-group col-md-6"><label for="music-license-url">URL bukti lisensi (opsional)</label><input id="music-license-url" name="license_url" type="url" class="form-control" value="{{ old('license_url', $editing?->license_url) }}" maxlength="500"></div>
            </div>
            <label class="d-block"><input type="checkbox" name="rights_confirmed" value="1" @checked(old('rights_confirmed')) required> Saya memastikan musik ini milik saya atau penggunaan dan distribusinya telah diizinkan.</label>
            <label class="mr-3"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $editing?->is_active ?? true))> Aktif dan tersedia bagi pengguna</label>
            <div><button class="btn btn-admin mt-2" type="submit">Simpan Musik</button>@if($editing)<a class="btn btn-default mt-2" href="{{ route('admin.music.index') }}">Batal</a>@endif</div>
        </form>
    </div>
</div>
<div class="card">
    <div class="card-header"><h3 class="card-title">Daftar musik</h3></div>
    <div class="card-body">
        <form method="GET" class="form-row mb-3">
            <div class="col-md-4 mb-2"><label class="sr-only" for="music-search">Cari musik</label><input id="music-search" class="form-control" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Cari judul atau artis"></div>
            <div class="col-md-3 mb-2"><label class="sr-only" for="music-category-filter">Kategori</label><select id="music-category-filter" name="category" class="form-control"><option value="">Semua kategori</option>@foreach($categories as $category)<option value="{{ $category }}" @selected(($filters['category'] ?? '') === $category)>{{ $category }}</option>@endforeach</select></div>
            <div class="col-md-3 mb-2"><label class="sr-only" for="music-status-filter">Status</label><select id="music-status-filter" name="status" class="form-control"><option value="">Semua status</option><option value="active" @selected(($filters['status'] ?? '') === 'active')>Aktif</option><option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>Nonaktif</option></select></div>
            <div class="col-md-2 mb-2"><button class="btn btn-admin btn-block" type="submit">Filter</button></div>
        </form>
        <div class="table-responsive">
            <table class="table table-striped">
                <thead><tr><th>Musik</th><th>Kategori</th><th>Lisensi</th><th>Durasi</th><th>Status / penggunaan</th><th>Preview &amp; aksi</th></tr></thead>
                <tbody>
                @forelse($tracks as $track)
                    <tr>
                        <td>
                            @if($track->cover_path)<img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($track->cover_path) }}" alt="Cover {{ $track->title }}" width="48" height="48" class="img-thumbnail mr-2">@endif
                            <strong>{{ $track->title }}</strong><br><small>{{ $track->artist }}</small>
                            @if($track->description)<br><small class="text-muted">{{ \Illuminate\Support\Str::limit($track->description, 100) }}</small>@endif
                        </td>
                        <td>{{ $track->category }}</td>
                        <td>{{ $track->license_name }} @if($track->license_url)<br><a href="{{ $track->license_url }}" target="_blank" rel="noopener noreferrer">Lihat lisensi</a>@endif</td>
                        <td>{{ $track->duration_seconds ? gmdate($track->duration_seconds >= 3600 ? 'H:i:s' : 'i:s', $track->duration_seconds) : '—' }}</td>
                        <td><span class="badge {{ $track->is_active ? 'badge-success' : 'badge-secondary' }}">{{ $track->is_active ? 'Aktif' : 'Nonaktif' }}</span><br><small>{{ $track->invitation_musics_count }} undangan memakai snapshot ini</small></td>
                        <td>
                            <audio controls preload="none" class="d-block mb-2" aria-label="Preview {{ $track->title }}"><source src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($track->audio_path) }}"></audio>
                            <a class="btn btn-xs btn-outline-admin" href="{{ route('admin.music.index', ['edit' => $track->id]) }}">Edit</a>
                            <form method="POST" action="{{ route('admin.music.destroy', $track) }}" class="d-inline" onsubmit="return confirm('Hapus musik ini? Musik yang masih dipakai undangan harus dinonaktifkan, bukan dihapus.')">@csrf @method('DELETE')<button class="btn btn-xs btn-outline-danger" type="submit" @disabled($track->invitation_musics_count > 0)>Hapus</button></form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center py-4">Belum ada musik dalam pustaka.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $tracks->links() }}
    </div>
</div>
@endsection
