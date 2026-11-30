<form method="POST" action="{{ $action }}" class="card-body">
    @csrf
    @if($updating) @method('PUT') @endif
    <div class="form-row">
        <div class="form-group col-md-4"><label>Kode</label><input class="form-control text-uppercase" name="code" value="{{ old('code', $voucher?->code) }}" required></div>
        <div class="form-group col-md-4"><label>Jenis diskon</label><select class="form-control" name="type"><option value="fixed" @selected(old('type', $voucher?->type ?? 'fixed') === 'fixed')>Nominal</option><option value="percentage" @selected(old('type', $voucher?->type) === 'percentage')>Persentase</option></select></div>
        <div class="form-group col-md-4"><label>Nilai diskon</label><input class="form-control" type="number" min="1" name="value" value="{{ old('value', $voucher?->value ?? 0) }}" required></div>
        <div class="form-group col-md-4"><label>Minimum transaksi</label><input class="form-control" type="number" min="0" name="minimum_order" value="{{ old('minimum_order', $voucher?->minimum_order ?? 0) }}" required></div>
        <div class="form-group col-md-4"><label>Maksimum diskon (opsional)</label><input class="form-control" type="number" min="1" name="maximum_discount" value="{{ old('maximum_discount', $voucher?->maximum_discount) }}"></div>
        <div class="form-group col-md-4"><label>Kuota global</label><input class="form-control" type="number" min="1" name="quota" value="{{ old('quota', $voucher?->quota) }}" placeholder="Tanpa batas"></div>
        <div class="form-group col-md-4"><label>Batas per user</label><input class="form-control" type="number" min="1" name="per_user_limit" value="{{ old('per_user_limit', $voucher?->per_user_limit) }}" placeholder="Tanpa batas"></div>
        <div class="form-group col-md-4"><label>Mulai berlaku</label><input class="form-control" type="datetime-local" name="starts_at" value="{{ old('starts_at', $voucher?->starts_at?->format('Y-m-d\TH:i')) }}"></div>
        <div class="form-group col-md-4"><label>Kedaluwarsa</label><input class="form-control" type="datetime-local" name="expires_at" value="{{ old('expires_at', $voucher?->expires_at?->format('Y-m-d\TH:i')) }}"></div>
        <div class="form-group col-md-6"><label>Template yang memenuhi syarat</label><input type="hidden" name="eligible_templates_present" value="1"><select class="form-control" name="eligible_template_ids[]" multiple size="5">@foreach($templates as $template)<option value="{{ $template->id }}" @selected(in_array((string) $template->id, array_map('strval', old('eligible_template_ids', $voucher?->eligible_template_ids ?? [])), true))>{{ $template->name }}</option>@endforeach</select></div>
        <div class="form-group col-md-6"><label>Kategori yang memenuhi syarat</label><input type="hidden" name="eligible_categories_present" value="1"><select class="form-control" name="eligible_category_ids[]" multiple size="5">@foreach($categories as $category)<option value="{{ $category->id }}" @selected(in_array((string) $category->id, array_map('strval', old('eligible_category_ids', $voucher?->eligible_category_ids ?? [])), true))>{{ $category->name }}</option>@endforeach</select></div>
    </div>
    <label><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $voucher?->is_active ?? true))> Aktif</label>
    <div><button class="btn btn-admin mt-2">Simpan Voucher</button>@if($updating)<a class="btn btn-default mt-2" href="{{ route('admin.vouchers.index') }}">Batal</a>@endif</div>
</form>
