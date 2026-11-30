@extends('layouts.user-dashboard')
@section('title', 'Daftar Tamu')
@section('content')
<div class="dashboard-page-header">
    <div><p>{{ $invitation->title }}</p><h1>Daftar Tamu</h1></div>
    <div class="page-action-row">
        <a class="btn btn-dashboard-outline" href="{{ route('invitation.guests.template', $invitation) }}"><i class="bi bi-download me-2"></i>Template Excel</a>
        <a class="btn btn-dashboard-outline" href="{{ route('invitation.guests.export', ['invitation' => $invitation] + request()->query()) }}"><i class="bi bi-file-earmark-spreadsheet me-2"></i>Export Excel</a>
        <a class="btn btn-dashboard" href="{{ route('invitation.guests.create', $invitation) }}"><i class="bi bi-plus-lg me-2"></i>Tambah Tamu</a>
    </div>
</div>
@if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
<div class="dashboard-stats guest-stats">
    <article><div><span>Total Tamu</span><strong>{{ $stats['total'] }}</strong></div></article>
    <article><div><span>Sudah Terkirim</span><strong>{{ $stats['sent'] }}</strong></div></article>
    <article><div><span>Belum Terkirim</span><strong>{{ $stats['pending'] }}</strong></div></article>
    <article><div><span>Kunjungan Tautan</span><strong>{{ $stats['visits'] }}</strong></div></article>
</div>
<div class="dashboard-card mb-3">
    <h2 class="h5">Import daftar tamu</h2>
    <form method="POST" action="{{ route('invitation.guests.import.preview', $invitation) }}" enctype="multipart/form-data" class="d-flex flex-wrap gap-2 align-items-end">
        @csrf
        <label class="form-label mb-0 flex-grow-1">File Excel (.xlsx, maks. 5 MB)
            <input class="form-control" type="file" name="file" accept=".xlsx" required>
        </label>
        <button class="btn btn-dashboard-outline" type="submit">Pratinjau Import</button>
    </form>
    @error('file')<small class="text-danger d-block mt-2">{{ $message }}</small>@enderror
</div>
<div class="dashboard-card">
    <form method="GET" action="{{ route('invitation.guests.index', $invitation) }}" class="table-toolbar">
        <input class="form-control" type="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Cari nama, WhatsApp, atau grup...">
        <select class="form-select" name="category"><option value="">Semua kategori</option>@foreach($categories as $category)<option value="{{ $category }}" @selected(($filters['category'] ?? '') === $category)>{{ $category }}</option>@endforeach</select>
        <select class="form-select" name="rsvp"><option value="">Semua status RSVP</option>@foreach(['pending' => 'Belum konfirmasi', 'attending' => 'Hadir', 'not_attending' => 'Tidak hadir', 'maybe' => 'Masih ragu'] as $value => $label)<option value="{{ $value }}" @selected(($filters['rsvp'] ?? '') === $value)>{{ $label }}</option>@endforeach</select>
        <select class="form-select" name="delivery"><option value="">Semua status kirim</option>@foreach(['pending' => 'Belum terkirim', 'sent' => 'Terkirim', 'failed' => 'Gagal'] as $value => $label)<option value="{{ $value }}" @selected(($filters['delivery'] ?? '') === $value)>{{ $label }}</option>@endforeach</select>
        <button class="btn btn-dashboard" type="submit">Filter</button>
    </form>
    @if($guests->isNotEmpty())
    <div class="d-flex flex-wrap gap-2 align-items-center mb-3">
        <form id="bulkUpdateForm" method="POST" action="{{ route('invitation.guests.bulk-update', $invitation) }}" class="d-flex gap-2">
            @csrf @method('PATCH')
            <select class="form-select" name="delivery_status" aria-label="Status pengiriman"><option value="sent">Tandai terkirim</option><option value="pending">Tandai belum terkirim</option><option value="failed">Tandai gagal</option></select>
            <button class="btn btn-dashboard-outline" type="submit">Ubah pilihan</button>
        </form>
        <form id="bulkDeleteForm" method="POST" action="{{ route('invitation.guests.bulk-delete', $invitation) }}">
            @csrf<button class="btn btn-outline-danger" type="submit">Hapus pilihan</button>
        </form>
    </div>
    @endif
    <div class="responsive-table">
        <table><thead><tr><th>Pilih</th><th>Tamu</th><th>Kontak / Grup</th><th>Tautan Personal</th><th>Kirim / RSVP</th><th>Kunjungan</th><th>Aksi</th></tr></thead>
            <tbody>
            @forelse($guests as $guest)
                <tr>
                    <td><input type="checkbox" class="guest-select" value="{{ $guest->id }}" aria-label="Pilih {{ $guest->name }}"></td>
                    <td><strong>{{ $guest->name }}</strong><small>{{ $guest->category ?: 'Tanpa kategori' }} · {{ $guest->group_name ?: 'Tanpa grup' }}</small></td>
                    <td>{{ $guest->whatsapp }}<small>{{ $guest->email }}</small></td>
                    <td><div class="d-flex gap-1"><input class="form-control form-control-sm" id="guest-link-{{ $guest->id }}" value="{{ $guest->personalUrl() }}" readonly aria-label="Tautan personal {{ $guest->name }}"><button class="btn btn-sm btn-dashboard-outline copy-guest-link" type="button" data-copy-target="guest-link-{{ $guest->id }}" aria-label="Salin tautan"><i class="bi bi-copy"></i></button></div></td>
                    <td>{{ ['pending' => 'Belum dikirim', 'sent' => 'Terkirim', 'failed' => 'Gagal'][$guest->delivery_status] ?? $guest->delivery_status }}<small>{{ ['pending' => 'Belum RSVP', 'attending' => 'Hadir', 'not_attending' => 'Tidak hadir', 'maybe' => 'Masih ragu'][$guest->rsvp_status] ?? $guest->rsvp_status }}</small></td>
                    <td>{{ $guest->visit_count }}<small>{{ $guest->last_visited_at?->diffForHumans() ?? 'Belum dibuka' }}</small></td>
                    <td><div class="row-actions">
                        <a href="{{ route('invitation.guests.qr', [$invitation, $guest]) }}" aria-label="QR {{ $guest->name }}"><i class="bi bi-qr-code"></i></a>
                        <a href="{{ route('invitation.guests.edit', [$invitation, $guest]) }}" aria-label="Edit {{ $guest->name }}"><i class="bi bi-pencil"></i></a>
                        <form method="POST" action="{{ route('invitation.guests.regenerate-token', [$invitation, $guest]) }}">@csrf<button type="submit" aria-label="Buat ulang tautan {{ $guest->name }}"><i class="bi bi-arrow-repeat"></i></button></form>
                        <form method="POST" action="{{ route('invitation.guests.destroy', [$invitation, $guest]) }}" onsubmit="return confirm('Hapus tamu ini?')">@csrf @method('DELETE')<button type="submit" aria-label="Hapus {{ $guest->name }}"><i class="bi bi-trash"></i></button></form>
                    </div></td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center py-4">Belum ada tamu yang cocok dengan filter.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $guests->links() }}
</div>
<div class="dashboard-card mt-3">
    <h2 class="h5">Check-in tamu</h2>
    <p>Masukkan token dari tautan atau QR tamu. Check-in ganda ditolak kecuali diizinkan admin.</p>
    <form method="POST" action="{{ route('invitation.guests.check-in', $invitation) }}" class="d-flex gap-2">
        @csrf
        <input class="form-control" name="token" maxlength="64" placeholder="Token personal 64 karakter" required>
        <button class="btn btn-dashboard" type="submit">Check-in</button>
    </form>
    @error('token')<small class="text-danger d-block mt-2">{{ $message }}</small>@enderror
</div>
@push('scripts')
<script>
document.querySelectorAll('.copy-guest-link').forEach(function(button) {
    button.addEventListener('click', function () {
        const field = document.getElementById(button.dataset.copyTarget);
        field.select();
        navigator.clipboard.writeText(field.value).then(function () {
            button.innerHTML = '<i class="bi bi-check2"></i>';
        });
    });
});
document.querySelectorAll('#bulkUpdateForm, #bulkDeleteForm').forEach(function(form) {
    form.addEventListener('submit', function (event) {
        const selected = Array.from(document.querySelectorAll('.guest-select:checked'));
        if (!selected.length) {
            event.preventDefault();
            alert('Pilih minimal satu tamu.');
            return;
        }
        selected.forEach(function (checkbox) {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'ids[]';
            input.value = checkbox.value;
            form.appendChild(input);
        });
    });
});
</script>
@endpush
@endsection
