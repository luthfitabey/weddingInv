@extends('layouts.user-dashboard')
@section('title', 'RSVP')
@section('content')
<div class="dashboard-page-header">
    <div><p>{{ $invitation->title }}</p><h1>RSVP</h1></div>
    <a class="btn btn-dashboard-outline" href="{{ route('invitation.rsvps.export', ['invitation' => $invitation] + request()->query()) }}"><i class="bi bi-download me-2"></i>Export Excel</a>
</div>
@if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
<div class="dashboard-stats">
    <article><div><span>Total Undangan</span><strong>{{ $stats['total'] }}</strong></div></article>
    <article><div><span>Jumlah Hadir</span><strong>{{ $stats['attending'] }}</strong></div></article>
    <article><div><span>Tidak Hadir</span><strong>{{ $stats['not_attending'] }}</strong></div></article>
    <article><div><span>Belum Konfirmasi</span><strong>{{ $stats['pending'] }}</strong></div></article>
</div>
<div class="dashboard-card mb-3">
    <h2 class="h5">Pengaturan respons</h2>
    <form method="POST" action="{{ route('invitation.engagement-settings', $invitation) }}" class="d-flex flex-wrap gap-3 align-items-center">
        @csrf @method('PATCH')
        <input type="hidden" name="rsvp_enabled" value="0"><label><input type="checkbox" name="rsvp_enabled" value="1" @checked($invitation->rsvp_enabled)> Aktifkan RSVP</label>
        <input type="hidden" name="rsvp_maybe_enabled" value="0"><label><input type="checkbox" name="rsvp_maybe_enabled" value="1" @checked($invitation->rsvp_maybe_enabled)> Izinkan “masih ragu”</label>
        <input type="hidden" name="wishes_enabled" value="0"><label><input type="checkbox" name="wishes_enabled" value="1" @checked($invitation->wishes_enabled)> Aktifkan buku tamu</label>
        <button class="btn btn-dashboard-outline" type="submit">Simpan Pengaturan</button>
    </form>
</div>
<div class="dashboard-grid rsvp-grid">
    <section class="dashboard-card">
        <div class="card-heading"><div><span>Rekap Kehadiran</span><h2>Ringkasan RSVP</h2></div></div>
        <div class="attendance-bars">
            <article><div><span>Hadir ({{ $stats['attending_invites'] }} undangan)</span><strong>{{ $stats['attending'] }} orang</strong></div><div class="bar"><i style="width:{{ $stats['attendance_rate'] }}%"></i></div></article>
            <article><div><span>Tidak Hadir</span><strong>{{ $stats['not_attending'] }}</strong></div><div class="bar"><i class="rose" style="width:{{ $stats['answered'] ? round(($stats['not_attending'] / $stats['answered']) * 100) : 0 }}%"></i></div></article>
            <article><div><span>Masih Ragu</span><strong>{{ $stats['maybe'] }}</strong></div><div class="bar"><i class="gold" style="width:{{ $stats['answered'] ? round(($stats['maybe'] / $stats['answered']) * 100) : 0 }}%"></i></div></article>
        </div>
    </section>
    <section class="dashboard-card">
        <div class="card-heading"><div><span>Tabel</span><h2>Respons Tamu</h2></div></div>
        <form method="GET" action="{{ route('invitation.rsvps.index', $invitation) }}" class="table-toolbar">
            <input class="form-control" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Cari nama atau WhatsApp">
            <select class="form-select" name="status"><option value="">Semua status</option>@foreach(['pending' => 'Belum', 'attending' => 'Hadir', 'not_attending' => 'Tidak hadir', 'maybe' => 'Masih ragu'] as $value => $label)<option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>@endforeach</select>
            <button class="btn btn-dashboard-outline" type="submit">Filter</button>
        </form>
        <div class="responsive-table"><table><thead><tr><th>Tamu</th><th>Status</th><th>Jumlah</th><th>Pesan</th><th>Waktu</th><th>Check-in</th></tr></thead><tbody>
            @forelse($guests as $guest)
                <tr><td><strong>{{ $guest->rsvp_name ?: $guest->name }}</strong><small>{{ $guest->whatsapp }}</small></td>
                    <td>{{ ['pending' => 'Belum konfirmasi', 'attending' => 'Hadir', 'not_attending' => 'Tidak hadir', 'maybe' => 'Masih ragu'][$guest->rsvp_status] ?? $guest->rsvp_status }}</td>
                    <td>{{ $guest->attendee_count }}</td><td>{{ $guest->rsvp_message }}</td>
                    <td>{{ $guest->rsvp_submitted_at?->format('d M Y H:i') ?? '—' }}</td>
                    <td>{{ $guest->checked_in_at?->format('d M Y H:i') ?? '—' }}</td></tr>
            @empty
                <tr><td colspan="6" class="text-center py-4">Belum ada data RSVP.</td></tr>
            @endforelse
        </tbody></table></div>
        {{ $guests->links() }}
    </section>
</div>
@endsection
