@extends('layouts.public')
@section('title', 'Halaman Tidak Ditemukan')
@section('content')
<section class="error-section"><div class="container"><div class="error-card"><span>404</span><h1>Halaman ini tidak ditemukan</h1><p>Tautan yang Anda buka mungkin telah dipindahkan atau tidak tersedia.</p><a class="btn btn-gold" href="{{ route('mockup.index') }}">Kembali ke Beranda</a></div></div></section>
@endsection
