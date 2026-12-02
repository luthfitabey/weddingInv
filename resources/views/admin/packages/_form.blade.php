<form method="POST" action="{{ $action }}" class="card-body">
    @csrf
    @if($updating) @method('PUT') @endif
    <div class="form-row">
        <div class="form-group col-md-6"><label>Nama</label><input class="form-control" name="name" value="{{ old('name', $package?->name) }}" required></div>
        <div class="form-group col-md-6"><label>Slug</label><input class="form-control" name="slug" value="{{ old('slug', $package?->slug) }}" required></div>
        <div class="form-group col-12"><label>Deskripsi</label><textarea class="form-control" name="description" rows="2" maxlength="2000">{{ old('description', $package?->description) }}</textarea></div>
        <div class="form-group col-md-4"><label>Harga (Rp)</label><input class="form-control" type="number" min="0" name="price" value="{{ old('price', $package?->price ?? 0) }}" required></div>
        <div class="form-group col-md-4"><label>Durasi (hari)</label><input class="form-control" type="number" min="1" name="duration_days" value="{{ old('duration_days', $package?->duration_days) }}" placeholder="Kosong hanya untuk paket gratis"></div>
        <div class="form-group col-md-4"><label>Kuota template (jumlah klaim)</label><input class="form-control" type="number" min="0" name="template_quota" value="{{ old('template_quota', $package?->template_quota ?? 0) }}" required><small class="form-text text-muted">0 berarti paket tidak memberi kuota untuk mengklaim template.</small></div>
        <div class="form-group col-md-4"><label>Kuota undangan</label><input class="form-control" type="number" min="0" name="invitation_quota" value="{{ old('invitation_quota', $package?->invitation_quota ?? 1) }}" required></div>
        <div class="form-group col-md-4"><label>Kuota tamu</label><input class="form-control" type="number" min="0" name="guest_quota" value="{{ old('guest_quota', $package?->guest_quota ?? 100) }}" required></div>
        <div class="form-group col-md-4"><label>Kuota galeri</label><input class="form-control" type="number" min="0" name="gallery_quota" value="{{ old('gallery_quota', $package?->gallery_quota ?? 10) }}" required></div>
        <div class="form-group col-md-4"><label>Harga promosi</label><input class="form-control" type="number" min="0" name="promotional_price" value="{{ old('promotional_price', $package?->promotional_price) }}"></div>
        <div class="form-group col-md-4"><label>Mulai promosi</label><input class="form-control" type="datetime-local" name="promotion_starts_at" value="{{ old('promotion_starts_at', $package?->promotion_starts_at?->format('Y-m-d\TH:i')) }}"></div>
        <div class="form-group col-md-4"><label>Akhir promosi</label><input class="form-control" type="datetime-local" name="promotion_ends_at" value="{{ old('promotion_ends_at', $package?->promotion_ends_at?->format('Y-m-d\TH:i')) }}"></div>
        <div class="form-group col-md-4"><label>Urutan</label><input class="form-control" type="number" min="0" name="sort_order" value="{{ old('sort_order', $package?->sort_order ?? 0) }}" required></div>
        <div class="form-group col-md-8"><label>Fitur (satu per baris; awali dengan - untuk fitur yang tidak termasuk)</label><textarea class="form-control" name="features_text" rows="4">{{ old('features_text', $package?->features->map(fn ($feature) => $feature->is_included ? $feature->name : '-'.$feature->name)->implode("\n")) }}</textarea></div>
    </div>
    <label class="mr-3"><input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $package?->is_featured ?? false))> Featured</label>
    <label><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $package?->is_active ?? true))> Aktif</label>
    <div><button class="btn btn-admin mt-2">Simpan Paket</button>@if($updating)<a href="{{ route('admin.packages.index') }}" class="btn btn-default mt-2">Batal</a>@endif</div>
</form>
