@extends('layouts.public')
@section('title', 'Daftar')
@section('content')
<section class="auth-section"><div class="container"><div class="auth-layout"><div class="auth-art"><div class="brand-mark"><x-brand-logo /></div><blockquote>Mulai cerita undangan Anda hari ini.</blockquote></div><form class="auth-card" method="POST" action="{{ route('register.store') }}">@csrf<h1>Buat akun baru</h1><p>Gratis dan hanya membutuhkan waktu sebentar.</p>
    <x-form-field label="Nama lengkap" name="name" placeholder="Nama Anda" autocomplete="name" required />
    <x-form-field label="Email" name="email" type="email" placeholder="nama@email.com" autocomplete="email" required />
    <x-form-field label="Nomor WhatsApp" name="whatsapp" type="tel" placeholder="Nomor WhatsApp aktif" autocomplete="tel" required />
    <x-form-field label="Kata sandi" name="password" type="password" placeholder="Minimal 8 karakter" autocomplete="new-password" required />
    <x-form-field label="Konfirmasi kata sandi" name="password_confirmation" type="password" autocomplete="new-password" required />
    @if($legalPagesPublished)
        <label class="form-check mb-3"><input class="form-check-input" name="terms" type="checkbox" value="1" @checked(old('terms')) required> Saya menyetujui <a href="{{ route('public.terms') }}">syarat dan ketentuan</a> serta <a href="{{ route('public.privacy') }}">kebijakan privasi</a></label>
    @else
        <div class="alert alert-info" role="status">Dokumen syarat dan kebijakan privasi belum dipublikasikan. Halaman terkait menampilkan status ini dan bukan dokumen resmi.</div>
        <label class="form-check mb-3"><input class="form-check-input" name="terms" type="checkbox" value="1" @checked(old('terms')) required> Saya memahami dokumen tersebut belum tersedia untuk ditinjau.</label>
    @endif
    @error('terms')<small class="form-text text-danger d-block mb-3">{{ $message }}</small>@enderror
    <button class="btn btn-gold w-100" type="submit">Daftar</button><p class="auth-switch">Sudah punya akun? <a href="{{ route('login') }}">Masuk</a></p></form></div></div></section>
@endsection
