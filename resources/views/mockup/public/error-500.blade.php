@extends('layouts.public')
@section('title', 'Kesalahan Sistem')
@section('content')
<section class="error-section"><div class="container"><div class="error-card"><span>500</span><h1>Terjadi gangguan sistem</h1><p>Silakan coba beberapa saat lagi. Tim kami sedang memeriksa masalah ini.</p><a class="btn btn-gold" href="{{ route('mockup.index') }}">Coba Lagi</a></div></div></section>
@endsection
