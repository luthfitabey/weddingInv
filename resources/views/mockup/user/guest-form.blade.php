@extends('layouts.user-dashboard')
@section('title', $guest ? 'Edit Tamu' : 'Tambah Tamu')
@section('content')
<div class="dashboard-page-header"><div><p>{{ $invitation->title }}</p><h1>{{ $guest ? 'Edit Tamu' : 'Tambah Tamu' }}</h1></div><a class="btn btn-dashboard-outline" href="{{ route('invitation.guests.index', $invitation) }}">Kembali ke daftar tamu</a></div>
<form class="dashboard-card" method="POST" action="{{ $guest ? route('invitation.guests.update', [$invitation, $guest]) : route('invitation.guests.store', $invitation) }}">
    @csrf
    @if($guest)@method('PUT')@endif
    <div class="row g-3">
        <div class="col-md-6"><label class="form-label" for="name">Nama tamu</label><input class="form-control" id="name" name="name" value="{{ old('name', $guest?->name) }}" maxlength="255" required>@error('name')<small class="text-danger">{{ $message }}</small>@enderror</div>
        <div class="col-md-6"><label class="form-label" for="whatsapp">Nomor WhatsApp</label><input class="form-control" id="whatsapp" name="whatsapp" type="tel" value="{{ old('whatsapp', $guest?->whatsapp) }}" maxlength="30" required>@error('whatsapp')<small class="text-danger">{{ $message }}</small>@enderror</div>
        <div class="col-md-6"><label class="form-label" for="email">Email (opsional)</label><input class="form-control" id="email" name="email" type="email" value="{{ old('email', $guest?->email) }}" maxlength="255">@error('email')<small class="text-danger">{{ $message }}</small>@enderror</div>
        <div class="col-md-6"><label class="form-label" for="category">Kategori</label><input class="form-control" id="category" name="category" value="{{ old('category', $guest?->category) }}" placeholder="Keluarga, teman, rekan kerja" maxlength="100">@error('category')<small class="text-danger">{{ $message }}</small>@enderror</div>
        <div class="col-md-6"><label class="form-label" for="group_name">Grup / keluarga / relasi</label><input class="form-control" id="group_name" name="group_name" value="{{ old('group_name', $guest?->group_name) }}" maxlength="150">@error('group_name')<small class="text-danger">{{ $message }}</small>@enderror</div>
        <div class="col-md-6"><label class="form-label" for="address">Alamat (opsional)</label><textarea class="form-control" id="address" name="address" rows="2" maxlength="1000">{{ old('address', $guest?->address) }}</textarea>@error('address')<small class="text-danger">{{ $message }}</small>@enderror</div>
        <div class="col-12"><label class="form-label" for="notes">Catatan (opsional)</label><textarea class="form-control" id="notes" name="notes" rows="3" maxlength="2000">{{ old('notes', $guest?->notes) }}</textarea>@error('notes')<small class="text-danger">{{ $message }}</small>@enderror</div>
    </div>
    <button class="btn btn-dashboard mt-3" type="submit">{{ $guest ? 'Simpan Perubahan' : 'Tambah Tamu' }}</button>
</form>
@endsection
