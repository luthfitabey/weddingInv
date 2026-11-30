@extends('layouts.public')
@section('title', 'Lupa Password')
@section('content')
<section class="auth-section auth-section-small"><div class="container"><div class="auth-layout auth-layout-centered"><form class="auth-card" method="POST" action="{{ route('password.email') }}">@csrf<div class="text-gold fs-2 mb-3"><i class="bi bi-envelope-paper"></i></div><h1>Reset kata sandi</h1><p>Masukkan email untuk menerima tautan pemulihan.</p>
    @if (session('status'))<div class="alert alert-success" role="status">{{ session('status') }}</div>@endif
    <x-form-field label="Email" name="email" type="email" placeholder="nama@email.com" autocomplete="email" required />
    <button class="btn btn-gold w-100" type="submit">Kirim Tautan Reset</button><p class="auth-switch"><a href="{{ route('login') }}">Kembali ke login</a></p></form></div></div></section>
@endsection
