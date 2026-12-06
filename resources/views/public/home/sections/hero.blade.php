@php
    $heroVideo = 'assets/videos/hero-wedding.mp4';
    $banner = collect($banners)->first();
    $bannerImage = $banner?->image_path
        && \Illuminate\Support\Facades\Storage::disk('public')->exists($banner->image_path)
        ? \Illuminate\Support\Facades\Storage::disk('public')->url($banner->image_path)
        : null;
    $heroPoster = is_file(public_path('assets/images/hero-poster.webp'))
        ? asset('assets/images/hero-poster.webp')
        : ($bannerImage ?: asset('mockup-assets/pattern.svg'));
@endphp
<section class="cinematic-hero" id="beranda" aria-labelledby="hero-title">
    <div class="cinematic-hero-media" aria-hidden="true">
        <img class="cinematic-hero-poster" src="{{ $heroPoster }}" alt="" fetchpriority="high">
        @if(is_file(public_path($heroVideo)))
            <video class="hero-video" data-src="{{ asset($heroVideo) }}" poster="{{ $heroPoster }}" muted loop playsinline preload="none" aria-hidden="true"></video>
        @endif
        <div class="cinematic-hero-shade"></div>
    </div>
    <div class="container cinematic-hero-content">
        <div class="cinematic-hero-copy" data-reveal>
            <span class="eyebrow">Elea's Invitation · Made for your forever</span>
            <h1 id="hero-title">Every Love Story Deserves a <em>Beautiful Invitation.</em></h1>
            <p>Abadikan momen istimewamu dalam undangan digital yang elegan, personal, dan berkesan. Ciptakan undangan impianmu dengan mudah bersama Elea's Invitation.</p>
            <div class="d-flex flex-wrap gap-3">
                @auth
                    <a class="btn btn-hero-primary" href="{{ route('dashboard') }}">Buat Undangan <i class="bi bi-arrow-up-right"></i></a>
                @else
                    <a class="btn btn-hero-primary" href="{{ route('register') }}">Buat Undangan <i class="bi bi-arrow-up-right"></i></a>
                @endauth
                <a class="btn btn-hero-secondary" href="{{ route('public.templates') }}">Jelajahi Template</a>
            </div>
        </div>
        <a class="hero-scroll-cue" href="#tentang" aria-label="Gulir ke pengenalan Elea's Invitation">
            <span>Discover the details</span><i class="bi bi-arrow-down"></i>
        </a>
    </div>
</section>

@push('styles')
    @php
        $heroPreload = null;
        if (is_file(public_path('assets/images/hero-poster.webp'))) {
            $heroPreload = asset('assets/images/hero-poster.webp');
        } elseif (!empty($bannerImage)) {
            $heroPreload = $bannerImage;
        }
    @endphp
    @if($heroPreload)
        <link rel="preload" as="image" href="{{ $heroPreload }}">
    @endif
@endpush
