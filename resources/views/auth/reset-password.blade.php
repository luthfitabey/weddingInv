@extends('layouts.public')
@section('title', 'Buat Kata Sandi Baru')
@section('content')
<section class="auth-section auth-section-small"><div class="container"><div class="auth-layout auth-layout-centered"><form class="auth-card" method="POST" action="{{ route('password.store') }}">
    @csrf
    <h1>Buat kata sandi baru</h1>
    <p>Gunakan kata sandi yang kuat untuk melindungi akun Anda.</p>
    <input type="hidden" name="token" value="{{ $token }}">
    <x-form-field label="Email" name="email" type="email" value="{{ old('email', $email) }}" autocomplete="email" required />
    <x-form-field label="Kata sandi baru" name="password" type="password" autocomplete="new-password" required />
    <x-form-field label="Konfirmasi kata sandi" name="password_confirmation" type="password" autocomplete="new-password" required />
    <button class="btn btn-gold w-100" type="submit">Simpan Kata Sandi</button>
</form></div></div></section>
@endsection
