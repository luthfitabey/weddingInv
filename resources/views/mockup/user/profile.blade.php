@extends('layouts.user-dashboard')
@section('title','Profil dan Keamanan')
@section('content')
<div class="dashboard-page-header"><div><p>Pengaturan akun</p><h1>Profil &amp; Keamanan</h1></div></div>
@if (session('status'))<div class="alert alert-success" role="status">{{ session('status') }}</div>@endif
<div class="profile-grid">
    <section class="dashboard-card">
        <h2>Profil</h2>
        <div class="profile-avatar">
            @if ($user->profile_photo_path)
                <img src="{{ Storage::disk('public')->url($user->profile_photo_path) }}" alt="Foto profil" width="72" height="72" class="rounded-circle">
            @else
                <div>{{ strtoupper(substr($user->name, 0, 2)) }}</div>
            @endif
            <form method="POST" action="{{ route('profile.photo') }}" enctype="multipart/form-data">
                @csrf
                <label class="btn btn-dashboard-outline">Ubah Foto<input class="visually-hidden" type="file" name="photo" accept="image/jpeg,image/png,image/webp" required onchange="this.form.submit()"></label>
                @error('photo')<small class="form-text text-danger d-block">{{ $message }}</small>@enderror
            </form>
        </div>
        <form method="POST" action="{{ route('profile.update') }}">
            @csrf @method('PUT')
            <div class="profile-fields">
                <label>Nama Lengkap<input class="form-control" name="name" value="{{ old('name', $user->name) }}" autocomplete="name" required>@error('name')<small class="text-danger">{{ $message }}</small>@enderror</label>
                <label>Email<input class="form-control" name="email" type="email" value="{{ old('email', $user->email) }}" autocomplete="email" required>@error('email')<small class="text-danger">{{ $message }}</small>@enderror</label>
                <label>Nomor WhatsApp<input class="form-control" name="whatsapp" type="tel" value="{{ old('whatsapp', $user->whatsapp) }}" autocomplete="tel" required>@error('whatsapp')<small class="text-danger">{{ $message }}</small>@enderror</label>
            </div>
            <p class="mt-3 mb-1">Status email: <strong>{{ $user->hasVerifiedEmail() ? 'Terverifikasi' : 'Belum terverifikasi' }}</strong></p>
            <p class="mb-3">Bergabung sejak {{ $user->created_at->translatedFormat('d F Y') }}</p>
            <button class="btn btn-dashboard" type="submit">Simpan Perubahan</button>
        </form>
    </section>
    <section class="dashboard-card">
        <h2>Keamanan</h2>
        <p>Ubah kata sandi akun Anda secara berkala.</p>
        <form method="POST" action="{{ route('profile.password') }}">
            @csrf @method('PUT')
            <label class="form-label" for="current_password">Kata sandi saat ini</label>
            <input class="form-control mb-2" id="current_password" name="current_password" type="password" autocomplete="current-password" required>
            @error('current_password')<small class="text-danger d-block mb-2">{{ $message }}</small>@enderror
            <label class="form-label" for="password">Kata sandi baru</label>
            <input class="form-control mb-2" id="password" name="password" type="password" autocomplete="new-password" required>
            @error('password')<small class="text-danger d-block mb-2">{{ $message }}</small>@enderror
            <label class="form-label" for="password_confirmation">Konfirmasi kata sandi baru</label>
            <input class="form-control mb-3" id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
            <button class="btn btn-dashboard" type="submit">Ubah Kata Sandi</button>
        </form>
    </section>
</div>
@endsection
