<section class="public-section"><div class="container">
    <div class="section-heading-row"><x-page-header eyebrow="Template Pilihan" title="Temukan gaya Anda" /><a class="btn btn-outline-gold" href="{{ route('public.templates') }}">Lihat Semua</a></div>
    <div class="template-card-grid mt-4">
        @forelse($templates as $template)
            <article class="template-card"><div class="template-preview-placeholder">@if($template->thumbnail_path)<img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($template->thumbnail_path) }}" alt="{{ $template->name }}" class="img-fluid">@endif<span class="template-label">{{ $template->is_premium ? 'Premium' : 'Gratis' }}</span><div class="template-mini-cover"><small>{{ strtoupper($template->event_type) }}</small><strong>A &amp; K</strong></div></div>
                <div class="template-card-body"><div><h3>{{ $template->name }}</h3><span>{{ $template->category?->name }}</span></div><strong>{{ \App\Support\Format::rupiah($template->price) }}</strong></div>
                <div class="template-card-actions"><a class="btn btn-outline-gold btn-sm" href="{{ route('public.template', $template->slug) }}">Detail</a><a class="btn btn-gold btn-sm" href="{{ route('public.template', $template->slug) }}">Pilih</a></div>
            </article>
        @empty<x-empty-state title="Template belum tersedia" message="Konten template akan ditambahkan oleh administrator." />@endforelse
    </div>
</div></section>
