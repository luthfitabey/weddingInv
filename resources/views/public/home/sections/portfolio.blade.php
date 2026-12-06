<section class="public-section"><div class="container"><div class="section-heading-row"><x-page-header eyebrow="Portofolio" title="Cerita yang telah kami bantu" :heading-level="2" /><a class="btn btn-outline-gold" href="{{ route('public.portfolio') }}">Lihat Semua</a></div>
    <div class="portfolio-grid mt-4">@forelse($portfolios as $portfolio)<article>
        @if($portfolio->image_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($portfolio->image_path))<img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($portfolio->image_path) }}" alt="{{ $portfolio->title }}" class="img-fluid" loading="lazy" decoding="async">@else<div class="portfolio-placeholder"><span aria-hidden="true">{{ \Illuminate\Support\Str::substr($portfolio->title, 0, 1) }}</span></div>@endif
        <h3>{{ $portfolio->title }}</h3><p>{{ $portfolio->event_type }}</p>
    </article>@empty<x-empty-state title="Belum ada portofolio" message="Portofolio terbaru akan ditampilkan di sini." />@endforelse</div>
</div></section>
