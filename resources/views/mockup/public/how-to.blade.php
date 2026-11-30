@extends('layouts.public')
@section('title', 'Cara Membuat Undangan')
@section('content')
<section class="catalog-header"><div class="container"><x-page-header eyebrow="Mulai" title="Buat undangan dalam tiga langkah" subtitle="Tidak perlu keahlian desain. Editor kami dibuat agar mudah digunakan." /></div></section>
<section class="public-section"><div class="container">
<div class="howto-list">@foreach([['1','Pilih desain','Telusuri katalog dan pilih template sesuai nuansa acara Anda.'],['2','Isi informasi','Lengkapi nama, tanggal, lokasi, foto, musik, dan fitur undangan.'],['3','Publikasikan','Tinjau hasilnya, lalu bagikan tautan atau QR kepada tamu.']] as $step)<article><span>{{ $step[0] }}</span><div><h2>{{ $step[1] }}</h2><p>{{ $step[2] }}</p></div></article>@endforeach</div>
<div class="text-center mt-5"><a class="btn btn-gold" href="{{ route('mockup.auth.register') }}">Mulai Sekarang</a></div>
</div></section>
@endsection
