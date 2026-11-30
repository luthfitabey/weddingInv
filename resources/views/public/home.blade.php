@extends('layouts.public')
@section('title','Elora Invitation - Undangan Digital Elegan')
@section('meta_description','Buat undangan digital elegan dengan template premium, RSVP, daftar tamu, dan amplop digital.')
@section('content')
<section class="public-hero">
    <div class="container">
        <div class="row align-items-center g-5">
            <div class="col-lg-6">
                @if(($banners ?? collect())->isNotEmpty())
                    @php($banner = $banners->first())
                    <div class="eyebrow">{{ $banner->title ?: 'Undangan untuk hari istimewa' }}</div>
                    <h1>{{ $banner->subtitle ?: 'Cerita cinta Anda, dibungkus indah.' }}</h1>
                    <div class="d-flex flex-wrap gap-2">
                        <a class="btn btn-gold" href="{{ route('public.templates') }}">{{ $banner->cta_label ?: 'Buat Undangan' }}</a>
                        <a class="btn btn-outline-gold" href="{{ route('public.templates') }}">Lihat Template</a>
                    </div>
                @else
                    <div class="eyebrow">Undangan untuk hari istimewa</div>
                    <h1>Cerita cinta Anda, <em>dibungkus indah.</em></h1>
                    <p>Buat undangan digital elegan dalam hitungan menit. Mudah dibagikan, personal, dan siap menjadi kenangan.</p>
                    <div class="d-flex flex-wrap gap-2">
                        <a class="btn btn-gold" href="{{ route('public.templates') }}">Buat Undangan</a>
                        <a class="btn btn-outline-gold" href="{{ route('public.templates') }}">Lihat Template</a>
                    </div>
                @endif
            </div>
            <div class="col-lg-6">
                <div class="hero-preview"><div class="hero-phone"><small>SAVE THE DATE</small><div class="hero-monogram">A<span>&amp;</span>K</div><h2>Aditya &amp; Kirana</h2><p>12 Desember 2026</p></div></div>
            </div>
        </div>
    </div>
</section>

<section class="public-section">
    <div class="container">
        <div class="section-heading-row"><x-page-header eyebrow="Template Pilihan" title="Temukan gaya Anda" /><a class="btn btn-outline-gold" href="{{ route('public.templates') }}">Lihat Semua</a></div>
        <div class="template-card-grid mt-4">
            @forelse($templates as $template)
                <article class="template-card">
                    <div class="template-preview-placeholder">
                        <span class="template-label">{{ $template->is_premium ? 'Premium' : 'Gratis' }}</span>
                        <div class="template-mini-cover"><small>{{ strtoupper($template->event_type) }}</small><strong>A &amp; K</strong></div>
                    </div>
                    <div class="template-card-body"><div><h3>{{ $template->name }}</h3><span>{{ $template->category?->name }}</span></div><strong>{{ \App\Support\Format::rupiah($template->price) }}</strong></div>
                    <div class="template-card-actions"><a class="btn btn-outline-gold btn-sm" href="{{ route('public.template', $template->slug) }}">Detail</a><a class="btn btn-gold btn-sm" href="{{ route('public.template', $template->slug) }}">Pilih</a></div>
                </article>
            @empty
                <div class="col-12"><x-empty-state title="Template belum tersedia" message="Konten template akan ditambahkan oleh administrator." /></div>
            @endforelse
        </div>
    </div>
</section>

<section class="public-section public-section-beige">
    <div class="container">
        <x-page-header eyebrow="Paket" title="Pilih paket yang tepat" subtitle="Mulai gratis atau buka semua fitur premium." />
        <div class="row g-3 mt-2">
            @forelse($packages as $package)
                <div class="col-md-4"><article class="pricing-card {{ $package->is_featured ? 'featured' : '' }}"><h3>{{ $package->name }}</h3><strong>{{ \App\Support\Format::rupiah($package->price) }}</strong><p>{{ $package->invitation_quota }} undangan · {{ $package->guest_quota }} tamu</p><a class="btn {{ $package->is_featured ? 'btn-gold' : 'btn-outline-gold' }} w-100" href="{{ route('public.pricing') }}">Lihat Paket</a></article></div>
            @empty
                <div class="col-12"><x-empty-state title="Paket belum tersedia" message="Paket akan ditampilkan setelah dikonfigurasi." /></div>
            @endforelse
        </div>
    </div>
</section>

<section class="public-section"><div class="container"><div class="section-heading-row"><x-page-header eyebrow="Portofolio" title="Cerita yang telah kami bantu" /><a class="btn btn-outline-gold" href="{{ route('public.portfolio') }}">Lihat Semua</a></div><div class="portfolio-grid mt-4">@forelse($portfolios as $portfolio)<article><div class="portfolio-placeholder"><span>{{ \Illuminate\Support\Str::substr($portfolio->title, 0, 1) }}</span></div><h3>{{ $portfolio->title }}</h3><p>{{ $portfolio->event_type }}</p></article>@empty<x-empty-state title="Belum ada portofolio" message="Portofolio terbaru akan ditampilkan di sini." />@endforelse</div></div></section>

<section class="public-section public-section-ink"><div class="container"><x-page-header eyebrow="Testimoni" title="Dipercaya oleh pasangan" /><div class="row g-3 mt-2">@forelse($testimonials as $testimonial)<div class="col-md-4"><article class="testimonial-card"><i class="bi bi-star-fill"></i><blockquote>{{ $testimonial->quote }}</blockquote><strong>{{ $testimonial->name }}</strong></article></div>@empty<div class="col-12"><x-empty-state title="Belum ada testimoni" message="Testimoni pelanggan akan ditampilkan di sini." /></div>@endforelse</div></div></section>

<section class="public-section"><div class="container"><div class="row g-5"><div class="col-lg-4"><x-page-header eyebrow="FAQ" title="Pertanyaan umum" /></div><div class="col-lg-8"><div class="accordion accordion-flush" id="homeFaq">@forelse($faqs as $index => $faq)<div class="accordion-item"><h2 class="accordion-header"><button class="accordion-button {{ $index ? 'collapsed' : '' }}" data-bs-toggle="collapse" data-bs-target="#homeFaq{{ $index }}">{{ $faq->question }}</button></h2><div id="homeFaq{{ $index }}" class="accordion-collapse collapse {{ $index ? '' : 'show' }}" data-bs-parent="#homeFaq"><div class="accordion-body">{{ $faq->answer }}</div></div></div>@empty<x-empty-state title="Belum ada FAQ" message="Pertanyaan umum akan ditampilkan di sini." />@endforelse</div></div></div></div></section>
@endsection
