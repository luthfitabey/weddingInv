<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', $siteSettings['seo.default_title'] ?? $siteSettings['brand.name'] ?? "Elea's Invitation")</title>
    <meta name="description" content="@yield('meta_description', $siteSettings['seo.default_description'] ?? 'Undangan digital elegan untuk momen istimewa Anda.')">
    @if(!empty($siteSettings['brand.favicon_path']))<link rel="icon" href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($siteSettings['brand.favicon_path']) }}">@endif
    <link rel="canonical" href="@yield('canonical', url()->current())">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:title" content="@yield('title', "Elea's Invitation")">
    <meta property="og:description" content="@yield('meta_description', 'Undangan digital elegan untuk momen istimewa Anda.')">
    <meta property="og:image" content="{{ !empty($siteSettings['brand.logo_path']) ? url(\Illuminate\Support\Facades\Storage::disk('public')->url($siteSettings['brand.logo_path'])) : asset('images/eleas-invitation-logo.png') }}">
    <meta name="twitter:card" content="summary">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/site.css') }}" rel="stylesheet">
    @stack('styles')
</head>
<body class="site-body @yield('body_class')">
    @hasSection('nav')
        @yield('nav')
    @else
        <nav class="navbar navbar-expand-lg public-navbar" aria-label="Navigasi utama">
            <div class="container">
                <a class="navbar-brand brand-mark" href="{{ route('public.home') }}">
                    @if(!empty($siteSettings['brand.logo_path']))<img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($siteSettings['brand.logo_path']) }}" alt="{{ $siteSettings['brand.name'] ?? "Elea's Invitation" }}" height="40">@else<x-brand-logo />@endif
                </a>
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#publicNavigation" aria-controls="publicNavigation" aria-expanded="false" aria-label="Buka navigasi">
                    <i class="bi bi-list"></i>
                </button>
                <div class="collapse navbar-collapse" id="publicNavigation">
                    <ul class="navbar-nav mx-auto mb-3 mb-lg-0 gap-lg-2">
                        <li class="nav-item"><a class="nav-link{{ request()->routeIs('public.home') ? ' active' : '' }}"{{ request()->routeIs('public.home') ? ' aria-current="page"' : '' }} href="{{ route('public.home') }}#beranda">Beranda</a></li>
                        <li class="nav-item"><a class="nav-link" href="{{ route('public.home') }}#fitur">Fitur</a></li>
                        <li class="nav-item"><a class="nav-link{{ request()->routeIs('public.templates', 'public.template') ? ' active' : '' }}" href="{{ route('public.templates') }}">Template</a></li>
                        <li class="nav-item"><a class="nav-link{{ request()->routeIs('public.pricing') ? ' active' : '' }}" href="{{ route('public.pricing') }}">Harga</a></li>
                        <li class="nav-item"><a class="nav-link" href="{{ route('public.home') }}#faq">FAQ</a></li>
                    </ul>
                    <div class="d-flex gap-2">
                        @auth
                            <a class="btn btn-outline-gold btn-sm" href="{{ route('dashboard') }}">Dashboard</a>
                            <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn btn-gold btn-sm" type="submit">Keluar</button></form>
                        @else
                            <a class="btn btn-outline-gold btn-sm" href="{{ route('login') }}">Masuk</a>
                            <a class="btn btn-gold btn-sm" href="{{ route('register') }}">Buat Undangan</a>
                        @endif
                    </div>
                </div>
            </div>
        </nav>
    @endif

    <main>@yield('content')</main>

    @hasSection('footer')
        @yield('footer')
    @else
        <footer class="public-footer">
            <div class="container py-5">
                <div class="row g-4">
                    <div class="col-lg-5">
                        <a class="brand-mark footer-brand" href="{{ route('public.home') }}">@if(!empty($siteSettings['brand.logo_path']))<img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($siteSettings['brand.logo_path']) }}" alt="{{ $siteSettings['brand.name'] ?? "Elea's Invitation" }}" height="40">@else<x-brand-logo />@endif</a>
                        <p class="mt-3 mb-0 text-white-50">{{ $siteSettings['brand.name'] ?? "Elea's Invitation" }} · Undangan digital elegan untuk momen yang paling berarti.</p>
                        @if(!empty($siteSettings['brand.contact_email']))<a href="mailto:{{ $siteSettings['brand.contact_email'] }}">{{ $siteSettings['brand.contact_email'] }}</a>@endif
                    </div>
                    <div class="col-6 col-lg-3">
                        <h6>Platform</h6>
                        <a href="{{ route('public.templates') }}">Template</a>
                        <a href="{{ route('public.pricing') }}">Paket &amp; Harga</a>
                        <a href="{{ route('public.faq') }}">FAQ</a>
                    </div>
                    <div class="col-6 col-lg-3">
                        <h6>Bantuan</h6>
                        <a href="{{ route('public.contact') }}">Kontak</a>
                        @php
                            $footerWhatsappDigits = preg_replace('/\D+/', '', (string) ($siteSettings['brand.whatsapp'] ?? '')) ?? '';
                            if (str_starts_with($footerWhatsappDigits, '00')) {
                                $footerWhatsappDigits = substr($footerWhatsappDigits, 2);
                            } elseif (str_starts_with($footerWhatsappDigits, '0')) {
                                $footerWhatsappDigits = '62'.substr($footerWhatsappDigits, 1);
                            } elseif (preg_match('/^8\d{7,12}$/', $footerWhatsappDigits)) {
                                $footerWhatsappDigits = '62'.$footerWhatsappDigits;
                            }
                            $footerWhatsappUrl = preg_match('/^[1-9]\d{7,14}$/', $footerWhatsappDigits) ? 'https://wa.me/'.$footerWhatsappDigits : null;
                        @endphp
                        @if($footerWhatsappUrl)<a href="{{ $footerWhatsappUrl }}" target="_blank" rel="noopener">WhatsApp</a>@endif
                        <a href="{{ route('public.terms') }}">Syarat &amp; Ketentuan</a>
                        <a href="{{ route('public.privacy') }}">Kebijakan Privasi</a>
                        @foreach(['facebook' => 'Facebook', 'instagram' => 'Instagram', 'tiktok' => 'TikTok'] as $key => $label)
                            @if(!empty($siteSettings['brand.'.$key]))<a href="{{ $siteSettings['brand.'.$key] }}" target="_blank" rel="noopener">{{ $label }}</a>@endif
                        @endforeach
                    </div>
                </div>
                <div class="footer-bottom mt-4 pt-3">&copy; {{ date('Y') }} {{ $siteSettings['brand.name'] ?? "Elea's Invitation" }}</div>
            </div>
        </footer>
    @endif

    <div class="toast-container position-fixed bottom-0 end-0 p-3">
        <div id="mockupToast" class="toast" role="status" aria-live="polite">
            <div class="toast-body d-flex align-items-center gap-2">
                <i class="bi bi-info-circle text-gold"></i>
                <span>Mockup: aksi ini belum terhubung</span>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('click', function (event) {
            const trigger = event.target.closest('[data-mockup-action]');
            if (!trigger) return;
            event.preventDefault();
            const toastElement = document.getElementById('mockupToast');
            if (toastElement && window.bootstrap) new bootstrap.Toast(toastElement).show();
        });
    </script>
    @stack('scripts')
</body>
</html>
