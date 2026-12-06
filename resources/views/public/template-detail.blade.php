@extends('layouts.public')
@section('title',$template->name)
@section('meta_description',$template->short_description ?: $template->description)
@section('content')
<section class="detail-section"><div class="container"><a class="back-link" href="{{ route('public.templates') }}"><i class="bi bi-arrow-left"></i>Kembali ke katalog</a><div class="row g-5 mt-1"><div class="col-lg-7"><div class="detail-gallery"><div class="detail-desktop-preview"><div class="desktop-window-bar"><span></span><span></span><span></span></div><div class="detail-cover-content"><small>{{ strtoupper($template->event_type) }}</small><strong>Aditya &amp; Kirana</strong><p>12 Desember 2026</p></div></div><div class="detail-mobile-preview"><small>{{ strtoupper($template->event_type) }}</small><strong>A &amp; K</strong></div></div></div><div class="col-lg-5"><span class="template-label">{{ $template->is_premium?'Premium':'Gratis' }}</span><h1 class="detail-title">{{ $template->name }}</h1><p class="detail-category">{{ $template->category?->name }} · {{ $template->event_type }}</p><p>{{ $template->description ?: $template->short_description }}</p><div class="detail-feature-list"><span><i class="bi bi-check2"></i>Data acara lengkap</span><span><i class="bi bi-check2"></i>Daftar tamu &amp; QR</span><span><i class="bi bi-check2"></i>RSVP &amp; ucapan</span><span><i class="bi bi-check2"></i>Musik &amp; amplop digital</span></div><div class="detail-price"><span>{{ $template->is_premium && $template->price > 0 ? 'Harga' : 'Akses' }}</span><strong>{{ $template->is_premium && $template->price > 0 ? \App\Support\Format::rupiah($template->price) : 'Gratis' }}</strong></div><div class="d-flex gap-2 flex-wrap">
@if($canUseTemplate)
    <form method="POST" action="{{ route('invitation.create') }}">@csrf<input type="hidden" name="template_id" value="{{ $template->id }}"><button class="btn btn-gold flex-grow-1" type="submit">{{ !$hasTemplateAccess && (!$template->is_premium || $template->price === 0) ? 'Gunakan Template Gratis' : 'Gunakan Template' }}</button></form>
@elseif(!$template->is_premium || $template->price === 0)
    @auth
        <form method="POST" action="{{ route('invitation.create') }}">@csrf<input type="hidden" name="template_id" value="{{ $template->id }}"><button class="btn btn-gold flex-grow-1" type="submit">Gunakan Template Gratis</button></form>
    @else
        <a class="btn btn-gold flex-grow-1" href="{{ route('register') }}">Daftar untuk Menggunakan Gratis</a>
    @endauth
@else
    <a class="btn btn-gold flex-grow-1" href="{{ route('purchase.checkout', $template->slug) }}">Beli Template</a>
@endif
@if($template->source_type === 'dynamic')
    <a class="btn btn-outline-gold" href="{{ route('public.template.dynamic-preview', $template->slug) }}" target="_blank" rel="noopener">Preview</a>
@elseif($template->registry_key && array_key_exists($template->registry_key, config('invitation_templates', [])))
    <a class="btn btn-outline-gold" href="{{ route('public.template.preview', $template->registry_key) }}" target="_blank" rel="noopener">Preview</a>
@else
    <span class="btn btn-outline-gold disabled" aria-disabled="true">Preview belum tersedia</span>
@endif</div></div></div></div></section>
<section class="public-section public-section-beige"><div class="container"><x-page-header eyebrow="Template Serupa" title="Pilihan lain untuk Anda" /><div class="template-card-grid mt-4">@forelse($similar as $item)<article class="template-card"><div class="template-preview-placeholder"><span class="template-label">{{ $item->is_premium?'Premium':'Gratis' }}</span><div class="template-mini-cover"><strong>A &amp; K</strong></div></div><div class="template-card-body"><div><h3>{{ $item->name }}</h3><span>{{ $item->category?->name }}</span></div><strong>{{ \App\Support\Format::rupiah($item->price) }}</strong></div><div class="template-card-actions"><a class="btn btn-gold btn-sm w-100" href="{{ route('public.template',$item->slug) }}">Lihat</a></div></article>@empty<x-empty-state title="Belum ada template serupa" />@endforelse</div></div></section>
@endsection
