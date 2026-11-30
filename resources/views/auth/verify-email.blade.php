@extends('layouts.public')
@section('title', 'Verifikasi Email')
@section('content')
<section class="auth-section auth-section-small"><div class="container"><div class="auth-layout auth-layout-centered"><div class="auth-card">
    <div class="text-gold fs-2 mb-3"><i class="bi bi-envelope-check"></i></div>
    <h1>Verifikasi alamat email</h1>
    <p>Kami telah mengirim tautan verifikasi ke <strong>{{ auth()->user()->email }}</strong>. Buka tautan tersebut untuk melanjutkan.</p>
    @if (session('status'))<div class="alert alert-success" role="status">{{ session('status') }}</div>@endif
    <form method="POST" action="{{ route('verification.send') }}">@csrf
        <button class="btn btn-gold w-100" type="submit">Kirim Ulang Tautan Verifikasi</button>
    </form>
    <form method="POST" action="{{ route('logout') }}" class="mt-3">@csrf
        <button class="btn btn-link w-100" type="submit">Keluar</button>
    </form>
</div></div></div></section>
@endsection
