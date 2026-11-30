@extends('layouts.public')
@section('title', 'Instruksi Pembayaran')
@section('content')
<section class="purchase-section"><div class="container"><div class="payment-layout"><div class="payment-card"><div class="payment-status-top"><span><i class="bi bi-hourglass-split"></i> Menunggu Pembayaran</span><div class="countdown" id="countdown">23:59:48</div></div><h1>Pembayaran QRIS</h1><p>Scan kode QR dengan aplikasi pembayaran Anda.</p><div class="qris-box"><div class="qris-pattern"><span>QRIS</span></div><strong>ELORA PAYMENT</strong></div><dl class="payment-details"><div><dt>Nomor Transaksi</dt><dd>INV-2026-12012</dd></div><div><dt>Jumlah Bayar</dt><dd>Rp 249.000</dd></div></dl><a class="btn btn-outline-gold w-100" href="{{ route('mockup.payment.status') }}">Cek Status</a></div></div></div></section>
@push('scripts')<script>let seconds=86388;setInterval(function(){seconds--;const h=String(Math.floor(seconds/3600)).padStart(2,'0'),m=String(Math.floor(seconds%3600/60)).padStart(2,'0'),s=String(seconds%60).padStart(2,'0');document.getElementById('countdown').textContent=h+':'+m+':'+s},1000)</script>@endpush
@endsection
