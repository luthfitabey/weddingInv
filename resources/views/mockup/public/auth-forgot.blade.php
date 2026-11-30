@extends('layouts.public')
@section('title', 'Lupa Password')
@section('content')
<section class="auth-section auth-section-small"><div class="container"><div class="auth-layout auth-layout-centered"><form class="auth-card"><div class="text-gold fs-2 mb-3"><i class="bi bi-envelope-paper"></i></div><h1>Reset kata sandi</h1><p>Masukkan email untuk menerima tautan pemulihan.</p><x-form-field label="Email" name="email" type="email" placeholder="nama@email.com" /><button class="btn btn-gold w-100" type="button" data-mockup-action>Kirim Tautan Reset</button><p class="auth-switch"><a href="{{ route('mockup.auth.login') }}">Kembali ke login</a></p></form></div></div></section>
@endsection
