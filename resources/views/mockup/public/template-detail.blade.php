@php
$template = collect($templates)->firstWhere('slug', $slug) ?? $templates[0];
@endphp
@extends('layouts.public')
@section('title', $template['name'])
@section('content')
<section class="detail-section">
    <div class="container">
        <a class="back-link" href="{{ route('mockup.templates') }}"><i class="bi bi-arrow-left"></i> Kembali ke katalog</a>
        <div class="row g-5 mt-1">
            <div class="col-lg-7">
                <div class="detail-gallery">
                    <div class="detail-desktop-preview"><div class="desktop-window-bar"><span></span><span></span><span></span></div><div class="detail-cover-content"><small>THE WEDDING OF</small><strong>Aditya &amp; Kirana</strong><p>12 Desember 2026</p></div></div>
                    <div class="detail-mobile-preview"><div class="mobile-speaker"></div><small>THE WEDDING OF</small><strong>A &amp; K</strong></div>
                </div>
            </div>
            <div class="col-lg-5">
                <span class="template-label">{{ $template['label'] }}</span>
                <h1 class="detail-title">{{ $template['name'] }}</h1>
                <p class="detail-category">{{ $template['category'] }} · Wedding</p>
                <p>Desain elegan dengan tipografi berkarakter, galeri foto, cerita perjalanan, RSVP, dan amplop digital dalam satu undangan yang mudah dibagikan.</p>
                <div class="detail-feature-list">
                    <span><i class="bi bi-check2"></i> Data acara lengkap</span><span><i class="bi bi-check2"></i> Daftar tamu &amp; QR</span><span><i class="bi bi-check2"></i> RSVP &amp; ucapan</span><span><i class="bi bi-check2"></i> Musik &amp; amplop digital</span>
                </div>
                <div class="detail-price"><span>Mulai dari</span><strong>{{ $template['price'] }}</strong></div>
                <div class="d-flex gap-2 flex-wrap"><a class="btn btn-gold flex-grow-1" href="{{ route('mockup.checkout') }}">Beli Template</a><a class="btn btn-outline-gold" href="{{ route('mockup.template.preview', ['slug' => $slug]) }}">Preview</a></div>
            </div>
        </div>
    </div>
</section>
<section class="public-section public-section-beige"><div class="container"><x-page-header eyebrow="Paket Mendukung" title="Dapat digunakan untuk" /><div class="row g-3 mt-2">@foreach(['Essential','Signature','Enterprise'] as $package)<div class="col-md-4"><article class="feature-card"><h3>{{ $package }}</h3><p>Undangan digital siap dipublikasi.</p></article></div>@endforeach</div></div></section>
@endsection
