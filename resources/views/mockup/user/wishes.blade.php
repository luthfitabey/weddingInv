@extends('layouts.user-dashboard')
@section('title', 'Buku Tamu Digital')
@section('content')
<div class="dashboard-page-header"><div><p>{{ $invitation->title }}</p><h1>Ucapan &amp; Doa</h1></div></div>
@if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
<div class="dashboard-stats">
    <article><div><span>Total Ucapan</span><strong>{{ $stats['total'] }}</strong></div></article>
    <article><div><span>Menunggu Moderasi</span><strong>{{ $stats['pending'] }}</strong></div></article>
    <article><div><span>Ditampilkan</span><strong>{{ $stats['approved'] }}</strong></div></article>
    <article><div><span>Ditolak</span><strong>{{ $stats['rejected'] }}</strong></div></article>
</div>
<div class="dashboard-card mb-3">
    <h2 class="h5">Pengaturan buku tamu</h2>
    <form method="POST" action="{{ route('invitation.engagement-settings', $invitation) }}" class="d-flex flex-wrap gap-3 align-items-center">
        @csrf @method('PATCH')
        <input type="hidden" name="rsvp_enabled" value="{{ $invitation->rsvp_enabled ? 1 : 0 }}">
        <input type="hidden" name="rsvp_maybe_enabled" value="{{ $invitation->rsvp_maybe_enabled ? 1 : 0 }}">
        <input type="hidden" name="wishes_enabled" value="0"><label><input type="checkbox" name="wishes_enabled" value="1" @checked($invitation->wishes_enabled)> Terima ucapan baru</label>
        <button class="btn btn-dashboard-outline" type="submit">Simpan Pengaturan</button>
    </form>
</div>
<section class="wish-message-list dashboard-card">
    <form method="GET" action="{{ route('invitation.wishes.index', $invitation) }}" class="table-toolbar">
        <input class="form-control" type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Cari nama atau ucapan">
        <select class="form-select" name="status"><option value="">Semua status</option>@foreach(['pending' => 'Menunggu', 'approved' => 'Ditampilkan', 'rejected' => 'Ditolak'] as $value => $label)<option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>@endforeach</select>
        <button class="btn btn-dashboard-outline" type="submit">Filter</button>
    </form>
    @forelse($wishes as $wish)
        <article class="py-3 border-top">
            <div class="d-flex justify-content-between gap-2"><strong>{{ $wish->sender_name }}</strong><span>{{ $wish->created_at->format('d M Y H:i') }}</span></div>
            <p class="my-2">{{ $wish->message }}</p>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <span>Status: {{ ['pending' => 'Menunggu moderasi', 'approved' => 'Ditampilkan', 'rejected' => 'Ditolak'][$wish->status] ?? $wish->status }}</span>
                <form method="POST" action="{{ route('invitation.wishes.moderate', [$invitation, $wish]) }}" class="d-flex gap-2">
                    @csrf @method('PATCH')
                    <select class="form-select form-select-sm" name="status" aria-label="Status ucapan">
                        @foreach(['pending' => 'Pending', 'approved' => 'Setujui', 'rejected' => 'Tolak'] as $value => $label)<option value="{{ $value }}" @selected($wish->status === $value)>{{ $label }}</option>@endforeach
                    </select>
                    <button class="btn btn-sm btn-dashboard-outline" type="submit">Simpan</button>
                </form>
                <form method="POST" action="{{ route('invitation.wishes.destroy', [$invitation, $wish]) }}" onsubmit="return confirm('Hapus ucapan ini?')">
                    @csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button>
                </form>
            </div>
        </article>
    @empty
        <p class="py-4 text-center">Belum ada ucapan untuk filter ini.</p>
    @endforelse
    {{ $wishes->links() }}
</section>
@endsection
