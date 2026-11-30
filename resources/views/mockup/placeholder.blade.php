@extends('layouts.public')

@section('title', $title." - Elea's Invitation Mockup")

@section('content')
<section class="mockup-placeholder-section">
    <div class="container">
        <div class="mockup-placeholder-card">
            <div class="placeholder-emblem"><i class="bi bi-layout-text-window-reverse"></i></div>
            <div class="eyebrow">Mockup UI</div>
            <h1>{{ $title }}</h1>
            <p>Halaman ini telah terdaftar dan akan dilengkapi pada batch implementasi berikutnya.</p>
            <a class="btn btn-outline-gold" href="{{ route('public.home') }}"><i class="bi bi-arrow-left me-2"></i>Kembali ke Beranda</a>
        </div>
    </div>
</section>
@endsection
