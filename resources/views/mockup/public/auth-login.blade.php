@extends('layouts.public')
@section('title', 'Masuk')
@section('content')
<section class="auth-section"><div class="container"><div class="auth-layout"><div class="auth-art"><div class="brand-mark"><x-brand-logo /></div><blockquote>“Setiap cerita cinta layak diceritakan dengan indah.”</blockquote></div><form class="auth-card" method="POST" action="{{ route('login.store') }}">@csrf<h1>Selamat datang kembali</h1><p>Masuk untuk mengelola undangan Anda.</p>
    @if (session('status'))<div class="alert alert-success" role="status">{{ session('status') }}</div>@endif
    <x-form-field label="Email" name="email" type="email" placeholder="nama@email.com" autocomplete="email" required />
    <x-form-field label="Kata sandi" name="password" type="password" placeholder="••••••••" autocomplete="current-password" required />
    <div class="d-flex justify-content-between mb-3"><label class="form-check"><input class="form-check-input" name="remember" type="checkbox" value="1" @checked(old('remember'))> Ingat saya</label><a class="text-gold" href="{{ route('password.request') }}">Lupa sandi?</a></div>
    <button class="btn btn-gold w-100" type="submit">Masuk</button><p class="auth-switch">Belum punya akun? <a href="{{ route('register') }}">Daftar</a></p></form></div></div></section>
@endsection
