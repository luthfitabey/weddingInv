@extends('layouts.adminlte')
@section('title', 'Audit Aktivitas Admin')
@section('content')
<div class="card"><div class="card-header"><h3 class="card-title">Log perubahan admin</h3></div><div class="card-body table-responsive">
    <table class="table table-striped"><thead><tr><th>Waktu</th><th>Admin</th><th>Aksi</th><th>User terkait</th><th>IP</th><th>Browser</th></tr></thead><tbody>
        @forelse($logs as $log)<tr><td>{{ $log->created_at->format('d M Y H:i:s') }}</td><td>{{ $log->actor?->name ?? 'Akun dihapus' }}</td><td>{{ $log->action }}</td><td>{{ $log->subjectUser?->name ?? '-' }}</td><td>{{ $log->ip_address }}</td><td class="text-truncate" style="max-width:180px">{{ $log->user_agent }}</td></tr>@empty<tr><td colspan="6" class="text-center">Belum ada aktivitas.</td></tr>@endforelse
    </tbody></table>{{ $logs->links() }}
</div></div>
@endsection
