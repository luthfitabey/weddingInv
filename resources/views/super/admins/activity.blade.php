@extends('layouts.superadmin')
@section('title', 'Riwayat Admin')
@section('content')
<p>Aktivitas untuk {{ $admin->name }} ({{ $admin->email }}).</p>
<div class="card"><div class="card-body table-responsive"><table class="table table-striped"><thead><tr><th>Waktu</th><th>Actor</th><th>Action</th><th>Resource</th><th>Metadata aman</th><th>IP</th></tr></thead><tbody>
@forelse($logs as $log)<tr><td>{{ $log->created_at->format('d M Y H:i:s') }}</td><td>{{ $log->actor?->name ?? 'System' }}</td><td>{{ $log->action }}</td><td>{{ $log->subject_type }} #{{ $log->subject_id }}</td><td>{{ json_encode($log->context, JSON_UNESCAPED_UNICODE) }}</td><td>{{ $log->ip_address }}</td></tr>@empty<tr><td colspan="6">Belum ada aktivitas.</td></tr>@endforelse
</tbody></table>{{ $logs->links() }}</div></div>
@endsection
