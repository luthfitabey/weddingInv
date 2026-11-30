@extends('layouts.user-dashboard')
@section('title', 'Undangan Saya')
@section('content')
<div class="dashboard-page-header">
    <div><p>Kelola acara</p><h1>Undangan Saya</h1></div>
    <form method="POST" action="{{ route('invitation.create') }}">@csrf<button class="btn btn-dashboard" type="submit"><i class="bi bi-plus-lg me-2"></i>Buat Undangan</button></form>
</div>
@if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
<div class="dashboard-card">
    <div class="responsive-table"><table>
        <thead><tr><th>Undangan</th><th>Template</th><th>Tamu</th><th>Status</th><th>Diperbarui</th><th>Kelola</th></tr></thead>
        <tbody>
        @forelse($invitations as $invitation)
            <tr>
                <td><strong>{{ $invitation->title }}</strong><small>/invitation/{{ $invitation->slug }}</small></td>
                <td>{{ $invitation->template->name }}</td>
                <td>{{ $invitation->guests_count }}</td>
                <td><x-status-badge :status="$invitation->status->value" :tone="$invitation->status->value === 'published' ? 'success' : 'neutral'" /></td>
                <td>{{ $invitation->updated_at->diffForHumans() }}</td>
                <td><div class="d-flex flex-wrap gap-1">
                    <a class="btn btn-sm btn-dashboard-outline" href="{{ route('invitation.editor', $invitation) }}">Editor</a>
                    <a class="btn btn-sm btn-dashboard-outline" href="{{ route('invitation.guests.index', $invitation) }}">Tamu</a>
                    <a class="btn btn-sm btn-dashboard-outline" href="{{ route('invitation.rsvps.index', $invitation) }}">RSVP</a>
                    <a class="btn btn-sm btn-dashboard-outline" href="{{ route('invitation.wishes.index', $invitation) }}">Ucapan</a>
                    @if($invitation->status->value === 'published')<a class="btn btn-sm btn-dashboard-outline" href="{{ route('invitation.public', $invitation->slug) }}" target="_blank" rel="noopener">Lihat</a>@endif
                </div></td>
            </tr>
        @empty
            <tr><td colspan="6" class="text-center py-4">Belum ada undangan.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    {{ $invitations->links() }}
</div>
@endsection
