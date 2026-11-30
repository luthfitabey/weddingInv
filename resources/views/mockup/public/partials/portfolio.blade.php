<section class="public-section">
    <div class="container">
        <div class="section-heading-row"><x-page-header eyebrow="Portofolio" title="Cerita yang telah kami bantu" /><a class="btn btn-outline-gold" href="{{ route('mockup.portfolio') }}">Lihat Semua</a></div>
        <div class="portfolio-grid mt-4">
            @foreach(['Rania & Bima','Nabila & Reza','Ayu & Dimas','Salma & Arga'] as $couple)
                <article><div class="portfolio-placeholder"><span>{{ substr($couple, 0, 1) }}</span></div><h3>{{ $couple }}</h3><p>Wedding · 12 Desember 2026</p></article>
            @endforeach
        </div>
    </div>
</section>
