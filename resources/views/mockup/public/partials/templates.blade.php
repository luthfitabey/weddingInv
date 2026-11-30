<section class="public-section public-section-beige">
    <div class="container">
        <div class="section-heading-row">
            <x-page-header eyebrow="Template Pilihan" title="Temukan gaya Anda" />
            <a class="btn btn-outline-gold" href="{{ route('mockup.templates') }}">Lihat Semua</a>
        </div>
        <div class="template-card-grid mt-4">
            @foreach(array_slice($templates, 0, 4) as $template)
                <article class="template-card">
                    <div class="template-preview-placeholder">
                        <span class="template-label">{{ $template['label'] }}</span>
                        <div class="template-mini-cover"><small>SAVE THE DATE</small><strong>A &amp; K</strong></div>
                    </div>
                    <div class="template-card-body">
                        <div><h3>{{ $template['name'] }}</h3><span>{{ $template['category'] }}</span></div>
                        <strong>{{ $template['price'] }}</strong>
                    </div>
                    <div class="template-card-actions">
                        <a class="btn btn-outline-gold btn-sm" href="{{ route('mockup.template.preview', ['slug' => $template['slug']]) }}">Preview</a>
                        <a class="btn btn-gold btn-sm" href="{{ route('mockup.template.detail', ['slug' => $template['slug']]) }}">Pilih</a>
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</section>
