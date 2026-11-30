@extends('layouts.adminlte')
@section('title', 'Pengaturan Website')
@section('content')
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<div class="card"><div class="card-header"><h3 class="card-title">Brand, Kontak, Sosial, SEO &amp; Pembayaran</h3></div><form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data" class="card-body">
    @csrf @method('PUT')
    <div class="form-row">
        <div class="form-group col-md-6"><label>Nama brand</label><input class="form-control" name="brand_name" value="{{ old('brand_name', $settings['brand.name'] ?? "Elea's Invitation") }}" readonly required></div>
        <div class="form-group col-md-6"><label>Email kontak (opsional)</label><input class="form-control" type="email" name="contact_email" value="{{ old('contact_email', $settings['brand.contact_email'] ?? '') }}"></div>
        <div class="form-group col-md-6"><label>WhatsApp</label><input class="form-control" name="whatsapp" value="{{ old('whatsapp', $settings['brand.whatsapp'] ?? '') }}"></div>
        <div class="form-group col-md-6"><label>Telepon</label><input class="form-control" name="phone" value="{{ old('phone', $settings['brand.phone'] ?? '') }}"></div>
        <div class="form-group col-md-4"><label>Facebook URL</label><input class="form-control" type="url" name="facebook" value="{{ old('facebook', $settings['brand.facebook'] ?? '') }}"></div>
        <div class="form-group col-md-4"><label>Instagram URL</label><input class="form-control" type="url" name="instagram" value="{{ old('instagram', $settings['brand.instagram'] ?? '') }}"></div>
        <div class="form-group col-md-4"><label>TikTok URL</label><input class="form-control" type="url" name="tiktok" value="{{ old('tiktok', $settings['brand.tiktok'] ?? '') }}"></div>
        <div class="form-group col-md-6"><label>Nama pengirim email</label><input class="form-control" name="mail_from_name" value="{{ old('mail_from_name', $settings['mail.from_name'] ?? config('mail.from.name')) }}" required></div>
        <div class="form-group col-md-6"><label>Alamat pengirim email</label><input class="form-control" type="email" name="mail_from_address" value="{{ old('mail_from_address', $settings['mail.from_address'] ?? config('mail.from.address')) }}" required></div>
        <div class="form-group col-md-6"><label>Default SEO title</label><input class="form-control" name="seo_title" value="{{ old('seo_title', $settings['seo.default_title'] ?? '') }}"></div>
        <div class="form-group col-md-6"><label>Default SEO description</label><textarea class="form-control" name="seo_description">{{ old('seo_description', $settings['seo.default_description'] ?? '') }}</textarea></div>
        <div class="form-group col-md-6"><label>Logo (JPG/PNG/WebP)</label><input class="form-control" type="file" name="logo" accept=".jpg,.jpeg,.png,.webp">@if(!empty($settings['brand.logo_path']))<small>Logo tersimpan.</small>@endif</div>
        <div class="form-group col-md-6"><label>Favicon (PNG)</label><input class="form-control" type="file" name="favicon" accept=".png">@if(!empty($settings['brand.favicon_path']))<small>Favicon tersimpan.</small>@endif</div>
    </div>
    <fieldset class="mb-3"><legend class="h6">Metode pembayaran yang tersedia</legend>
        @foreach(['qris'=>'QRIS','va'=>'Virtual Account','ewallet'=>'E-Wallet','manual'=>'Transfer Manual'] as $method=>$label)
            <label class="mr-3"><input type="checkbox" name="payment_methods[]" value="{{ $method }}" @checked(in_array($method, old('payment_methods', $enabledMethods), true))> {{ $label }}</label>
        @endforeach
    </fieldset>
    <div class="alert alert-info">Kunci server Midtrans: <strong>{{ $midtransConfigured ? 'terkonfigurasi di environment' : 'belum dikonfigurasi' }}</strong>. Secret tidak disimpan atau ditampilkan melalui halaman admin.</div>
    <button class="btn btn-admin">Simpan Pengaturan</button>
</form></div>
@endsection
