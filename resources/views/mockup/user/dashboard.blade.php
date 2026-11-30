@extends('layouts.user-dashboard')
@section('title',"Dashboard - Elea's Invitation")
@section('content')
<div class="dashboard-page-header"><div><p>Senin, 12 Desember 2026</p><h1>Selamat datang, Nadya</h1></div><a class="btn btn-dashboard" href="{{ route('mockup.user.editor') }}"><i class="bi bi-plus-lg me-2"></i>Buat Undangan</a></div>
<div class="dashboard-stats">
    <article><div class="stat-icon gold"><i class="bi bi-envelope-heart"></i></div><div><span>Undangan Aktif</span><strong>3</strong><small>+1 bulan ini</small></div></article>
    <article><div class="stat-icon sage"><i class="bi bi-people"></i></div><div><span>Total Tamu</span><strong>248</strong><small>32 baru</small></div></article>
    <article><div class="stat-icon blue"><i class="bi bi-calendar-check"></i></div><div><span>RSVP Hadir</span><strong>186</strong><small>75% dari tamu</small></div></article>
    <article><div class="stat-icon rose"><i class="bi bi-chat-heart"></i></div><div><span>Ucapan Baru</span><strong>24</strong><small>8 belum dibaca</small></div></article>
</div>
<div class="dashboard-grid">
    <section class="dashboard-card invitation-overview"><div class="card-heading"><div><span>Undangan Terakhir</span><h2>Pernikahan Aditya &amp; Kirana</h2></div><a href="{{ route('mockup.user.invitations') }}">Lihat semua</a></div><div class="last-invitation"><div class="invitation-cover-mini">A <span>&amp;</span> K</div><div class="invitation-detail"><div class="status-line"><x-status-badge status="Publik" tone="success" /><span>Diperbarui 12 menit lalu</span></div><dl><div><dt>Template</dt><dd>Classic Luxury</dd></div><div><dt>Paket</dt><dd>Signature</dd></div><div><dt>Tautan</dt><dd>elea.id/demo-aditya-kirana</dd></div></dl><div class="card-actions"><a class="btn btn-dashboard-outline" href="{{ route('mockup.user.editor') }}"><i class="bi bi-pencil"></i>Edit</a><a class="btn btn-dashboard-outline" href="{{ route('invitation.public', ['slug' => 'demo-aditya-kirana']) }}" target="_blank" rel="noopener"><i class="bi bi-eye"></i>Preview</a><button class="btn btn-dashboard" data-mockup-action><i class="bi bi-share"></i>Salin Link</button></div></div></div></section>
    <section class="dashboard-card activity-card"><div class="card-heading"><div><span>Aktivitas</span><h2>Terbaru</h2></div></div><div class="activity-list"><article><i class="bi bi-check-circle-fill success"></i><div><strong>RSVP baru diterima</strong><span>Raka · 5 menit lalu</span></div></article><article><i class="bi bi-chat-heart-fill gold-text"></i><div><strong>Ucapan baru</strong><span>Nadya · 18 menit lalu</span></div></article><article><i class="bi bi-link-45deg blue-text"></i><div><strong>Undangan dipublikasikan</strong><span>Aditya &amp; Kirana · 2 jam lalu</span></div></article></div></section>
</div>
@endsection
