<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Dashboard - Elora')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/user-dashboard.css') }}" rel="stylesheet">
    @stack('styles')
</head>
<body class="user-dashboard">
<aside class="dashboard-sidebar" id="dashboardSidebar">
    <a class="dashboard-brand" href="{{ route('mockup.user.dashboard') }}"><span>E</span><strong>Elora</strong></a>
    <nav class="dashboard-nav" aria-label="Navigasi dashboard">
        <a href="{{ route('mockup.user.dashboard') }}" class="{{ request()->routeIs('mockup.user.dashboard') ? 'active' : '' }}"><i class="bi bi-grid"></i><span>Dashboard</span></a>
        <a href="{{ route('mockup.user.templates') }}" class="{{ request()->routeIs('mockup.user.templates') ? 'active' : '' }}"><i class="bi bi-window-stack"></i><span>Template Saya</span></a>
        <a href="{{ route('mockup.user.invitations') }}" class="{{ request()->routeIs('mockup.user.invitations') ? 'active' : '' }}"><i class="bi bi-envelope-heart"></i><span>Undangan Saya</span></a>
        <a href="{{ route('mockup.user.guests') }}" class="{{ request()->routeIs('mockup.user.guests') ? 'active' : '' }}"><i class="bi bi-people"></i><span>Daftar Tamu</span></a>
        <a href="{{ route('mockup.user.rsvp') }}" class="{{ request()->routeIs('mockup.user.rsvp') ? 'active' : '' }}"><i class="bi bi-calendar-check"></i><span>RSVP</span></a>
        <a href="{{ route('mockup.user.wishes') }}" class="{{ request()->routeIs('mockup.user.wishes') ? 'active' : '' }}"><i class="bi bi-chat-heart"></i><span>Ucapan</span></a>
        <a href="{{ route('mockup.user.payments') }}" class="{{ request()->routeIs('mockup.user.payments') ? 'active' : '' }}"><i class="bi bi-credit-card"></i><span>Pembayaran</span></a>
    </nav>
    <div class="sidebar-profile">
        <div class="avatar">NP</div>
        <div><strong>Nadya Putri</strong><small>akun@elora.id</small></div>
        <a href="{{ route('mockup.user.profile') }}" aria-label="Profil"><i class="bi bi-three-dots"></i></a>
    </div>
</aside>
<div class="dashboard-shell">
    <header class="dashboard-topbar">
        <button class="sidebar-toggle" type="button" aria-label="Buka menu" onclick="document.getElementById('dashboardSidebar').classList.toggle('open')"><i class="bi bi-list"></i></button>
        <div class="topbar-search"><i class="bi bi-search"></i><input type="search" placeholder="Cari undangan atau tamu..." aria-label="Cari"></div>
        <button class="icon-button" type="button" aria-label="Notifikasi" data-toast><i class="bi bi-bell"></i><span></span></button>
    </header>
    <main class="dashboard-content">@yield('content')</main>
</div>
<div class="toast-container position-fixed bottom-0 end-0 p-3"><div id="dashboardToast" class="toast" role="status"><div class="toast-body"><i class="bi bi-info-circle text-warning me-2"></i>Mockup: aksi ini belum terhubung</div></div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.querySelectorAll('[data-toast]').forEach(function(button){button.addEventListener('click',function(){new bootstrap.Toast(document.getElementById('dashboardToast')).show();});});
document.addEventListener('click',function(event){if(event.target.closest('[data-mockup-action]')){event.preventDefault();new bootstrap.Toast(document.getElementById('dashboardToast')).show();}});
</script>
@stack('scripts')
</body>
</html>
