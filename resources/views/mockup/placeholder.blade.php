@extends('layouts.public')

@section('title', $title.' - Elora Mockup')

@section('content')
<section class="mockup-placeholder-section">
    <div class="container">
        <div class="mockup-placeholder-card">
            <div class="placeholder-emblem"><i class="bi bi-layout-text-window-reverse"></i></div>
            <div class="eyebrow">Mockup UI</div>
            <h1>{{ $title }}</h1>
            <p>Halaman ini telah terdaftar dan akan dilengkapi pada batch implementasi berikutnya.</p>
            <a class="btn btn-outline-gold" href="{{ route('mockup.index') }}"><i class="bi bi-arrow-left me-2"></i>Kembali ke Indeks</a>
        </div>
    </div>
</section>
@endsection
