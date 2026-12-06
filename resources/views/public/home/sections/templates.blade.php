<section class="public-section templates-section" id="templates">
    <div class="container">
        <div class="section-heading-row" data-reveal>
            <x-page-header eyebrow="Pilihan desain" title="Temukan gaya yang terasa seperti Anda." subtitle="Jelajahi desain yang tersedia dan pilih yang paling dekat dengan cerita Anda." :heading-level="2" />
            <a class="text-link" href="{{ route('public.templates') }}">Lihat semua template <i class="bi bi-arrow-right"></i></a>
        </div>
        @if(count($categories))
            <nav class="template-category-links" aria-label="Kategori template">
                @foreach($categories as $category)
                    <a href="{{ route('public.templates', ['category' => $category->slug]) }}">{{ $category->name }}</a>
                @endforeach
            </nav>
        @endif
        <div class="template-card-grid editorial-template-grid">
            @forelse($templates as $template)
                @php
                    $previewUrl = null;
                    if ($template->source_type === 'dynamic' && $template->current_version) {
                        $previewUrl = route('public.template.dynamic-preview', $template->slug);
                    } elseif ($template->registry_key && array_key_exists($template->registry_key, config('invitation_templates', []))) {
                        $previewUrl = route('public.template.preview', $template->registry_key);
                    }
                @endphp
                <article class="template-card editorial-template-card" data-reveal>
                    <a class="template-artwork" href="{{ route('public.template', $template->slug) }}" aria-label="Lihat detail {{ $template->name }}">
                        @if($template->thumbnail_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($template->thumbnail_path))
                            <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($template->thumbnail_path) }}" alt="Pratinjau template {{ $template->name }}" loading="lazy" decoding="async">
                        @elseif($previewUrl)
                            <iframe src="{{ $previewUrl }}" title="Pratinjau desain {{ $template->name }}" loading="lazy" tabindex="-1" aria-hidden="true"></iframe>
                        @else
                            <div class="template-artwork-placeholder"><span>{{ $template->category?->name ?? $template->event_type }}</span><strong>{{ $template->name }}</strong></div>
                        @endif
                        <span class="template-label">{{ $template->is_premium ? 'Premium' : ($template->price > 0 ? 'Berbayar' : 'Gratis') }}</span>
                    </a>
                    <div class="template-card-body">
                        <div><h3>{{ $template->name }}</h3><span>{{ $template->category?->name }}</span></div>
                        <strong>{{ $template->price > 0 ? \App\Support\Format::rupiah($template->price) : 'Gratis' }}</strong>
                    </div>
                    <div class="template-card-actions">
                        @if($previewUrl)
                            <a class="btn btn-outline-gold btn-sm" href="{{ $previewUrl }}" target="_blank" rel="noopener">Preview</a>
                        @else
                            <a class="btn btn-outline-gold btn-sm" href="{{ route('public.template', $template->slug) }}">Detail</a>
                        @endif
                        <a class="btn btn-gold btn-sm" href="{{ route('public.template', $template->slug) }}">Gunakan Template</a>
                    </div>
                </article>
            @empty
                <div class="col-12"><x-empty-state title="Template belum tersedia" message="Silakan kunjungi kembali katalog setelah template dipublikasikan." /></div>
            @endforelse
        </div>
    </div>
</section>
