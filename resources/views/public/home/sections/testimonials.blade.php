<section class="public-section public-section-ink"><div class="container"><x-page-header eyebrow="Testimoni" title="Dipercaya oleh pasangan" /><div class="row g-3 mt-2">
    @forelse($testimonials as $testimonial)<div class="col-md-4"><article class="testimonial-card"><i class="bi bi-star-fill"></i><blockquote>{{ $testimonial->quote }}</blockquote><strong>{{ $testimonial->name }}</strong></article></div>
    @empty<div class="col-12"><x-empty-state title="Belum ada testimoni" message="Testimoni pelanggan akan ditampilkan di sini." /></div>@endforelse
</div></div></section>
