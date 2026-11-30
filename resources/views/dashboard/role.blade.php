@extends('layouts.public')
@section('title', $title)
@section('content')
<section class="section-padding"><div class="container">
    <p class="text-gold mb-2">Dashboard</p>
    <h1>{{ $title }}</h1>
    <p>Selamat datang, {{ auth()->user()->name }}.</p>
    <div class="d-flex flex-wrap gap-2 mt-4">
        <a class="btn btn-gold" href="{{ route('profile.edit') }}">Profil &amp; Keamanan</a>
        <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn btn-outline-gold" type="submit">Keluar</button></form>
    </div>
</div></section>
@endsection
