@php
    $showcaseTemplate = collect($templates)->first(function ($template) {
        return ($template->source_type === 'dynamic' && $template->current_version)
            || ($template->registry_key && array_key_exists($template->registry_key, config('invitation_templates', [])));
    });
    $showcaseUrl = null;
    if ($showcaseTemplate) {
        $showcaseUrl = $showcaseTemplate->source_type === 'dynamic'
            ? route('public.template.dynamic-preview', $showcaseTemplate->slug)
            : route('public.template.preview', $showcaseTemplate->registry_key);
    }
@endphp
<section class="public-section showcase-section" id="pengalaman">
    <div class="container showcase-layout">
        <div class="showcase-copy" data-reveal>
            <span class="eyebrow">A closer look</span>
            <h2>Bayangkan undangan Anda, sebelum dibagikan.</h2>
            <p>Lihat salah satu desain yang benar-benar tersedia di katalog Elea's Invitation. Setiap template memiliki halaman preview tersendiri sebelum Anda memilihnya.</p>
            @if($showcaseTemplate)
                <a class="text-link" href="{{ route('public.template', $showcaseTemplate->slug) }}">Lihat {{ $showcaseTemplate->name }} <i class="bi bi-arrow-right"></i></a>
            @else
                <a class="text-link" href="{{ route('public.templates') }}">Jelajahi katalog <i class="bi bi-arrow-right"></i></a>
            @endif
        </div>
        <div class="showcase-preview" data-reveal>
            @if($showcaseUrl)
                <div class="showcase-browser-bar" aria-hidden="true"><span></span><span></span><span></span><small>Preview template</small></div>
                <iframe src="{{ $showcaseUrl }}" title="Preview template {{ $showcaseTemplate->name }}" loading="lazy"></iframe>
            @else
                <div class="showcase-preview-empty">
                    <i class="bi bi-envelope-paper" aria-hidden="true"></i>
                    <p>Preview akan tersedia setelah template yang dapat dipratinjau dipublikasikan.</p>
                </div>
            @endif
        </div>
    </div>
</section>
