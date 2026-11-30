<section class="public-hero">
    <div class="container"><div class="row align-items-center g-5">
        <div class="col-lg-6">
            @if(!empty($banners) && $banners[0]->is_active)
                @php($banner = $banners[0])
                <div class="eyebrow">{{ $banner->title ?: 'Undangan untuk hari istimewa' }}</div>
                <h1>{{ $banner->subtitle ?: 'Cerita cinta Anda, dibungkus indah.' }}</h1>
                <a class="btn btn-gold" href="{{ $banner->cta_url ?: route('public.templates') }}">{{ $banner->cta_label ?: 'Buat Undangan' }}</a>
                <a class="btn btn-outline-gold" href="{{ route('public.templates') }}">Lihat Template</a>
            @else
                <div class="eyebrow">Undangan untuk hari istimewa</div><h1>Cerita cinta Anda, <em>dibungkus indah.</em></h1>
                <p>Buat undangan digital elegan yang mudah dibagikan dan personal.</p>
                <a class="btn btn-gold" href="{{ route('public.templates') }}">Buat Undangan</a>
                <a class="btn btn-outline-gold" href="{{ route('public.templates') }}">Lihat Template</a>
            @endif
        </div>
        <div class="col-lg-6"><div class="hero-preview"><div class="hero-phone"><small>SAVE THE DATE</small><div class="hero-monogram">A<span>&amp;</span>K</div><h2>Aditya &amp; Kirana</h2><p>Hari istimewa Anda, cerita Anda.</p></div></div></div>
    </div></div>
</section>
