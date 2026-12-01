@extends('layouts.public')
@section('title','Checkout')
@section('content')
@php
    $isPackage = $package !== null;
    $product = $package ?? $template;
    $price = $isPackage ? $package->current_price : $template->price;
@endphp
<section class="purchase-section"><div class="container"><x-page-header eyebrow="Checkout" title="Selesaikan Pembelian" /><div class="checkout-layout">
<form method="POST" action="{{ route('purchase.store') }}" class="checkout-main">@csrf
    @if($errors->any())<div class="alert alert-danger" role="alert"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    @if($isPackage)<input type="hidden" name="package_slug" value="{{ $package->slug }}">@else<input type="hidden" name="template_slug" value="{{ $template->slug }}">@endif
    <div class="checkout-card"><h2>Metode Pembayaran</h2>
        @forelse($enabledMethods as $index => $value)
            <label class="payment-option"><input type="radio" name="method" value="{{ $value }}" @checked(old('method', $enabledMethods[0] ?? null) === $value)><span><strong>{{ $methodLabels[$value] }}</strong></span></label>
        @empty
            <div class="alert alert-warning mb-0" role="status">Belum ada metode pembayaran aktif. Silakan hubungi admin sebelum melakukan pembelian.</div>
        @endforelse
        @error('method')<small class="text-danger">{{ $message }}</small>@enderror
        @error('product')<small class="text-danger">{{ $message }}</small>@enderror
    </div>
    <div class="checkout-card"><h2>Voucher</h2><div class="voucher-row"><input class="form-control" name="voucher" value="{{ old('voucher') }}" placeholder="Masukkan kode voucher">@error('voucher')<small class="text-danger">{{ $message }}</small>@enderror</div></div>
    <p class="small text-muted">Harga dan potongan dihitung oleh server. Pembayaran hanya dianggap lunas setelah diverifikasi.</p>
    <button class="btn btn-gold" type="submit" @disabled(count($enabledMethods) === 0)>Buat Pesanan</button>
</form>
<aside class="order-summary"><h2>Ringkasan Pesanan</h2><div class="order-template"><div class="order-thumb">{{ $isPackage ? 'P' : 'A&K' }}</div><div><strong>{{ $product->name }}</strong><small>{{ $isPackage ? 'Paket Premium' : ($template->category?->name ?? 'Template Undangan') }}</small></div></div>
    @if($isPackage)
        @if($package->description)<p>{{ $package->description }}</p>@endif
        <p class="small">Durasi {{ $package->duration_days }} hari</p>
        <ul class="small">@foreach($package->features as $feature)<li>{{ $feature->is_included ? '✓' : '—' }} {{ $feature->name }}</li>@endforeach<li>{{ $package->invitation_quota }} undangan, {{ $package->guest_quota }} tamu per undangan, {{ $package->gallery_quota }} foto per undangan</li></ul>
    @endif
    <dl><div><dt>Subtotal</dt><dd>{{ \App\Support\Format::rupiah($price) }}</dd></div><div class="order-total"><dt>Total sebelum voucher</dt><dd>{{ \App\Support\Format::rupiah($price) }}</dd></div></dl>
</aside></div></div></section>
@endsection
