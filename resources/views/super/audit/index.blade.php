@extends('layouts.superadmin')
@section('title', 'Audit Activity')
@section('content')
<div class="card"><div class="card-body table-responsive"><table class="table table-striped"><thead><tr><th>Timestamp</th><th>Actor</th><th>Action</th><th>Resource</th><th>Metadata</th><th>IP / User Agent</th></tr></thead><tbody>
@forelse($logs as $log)<tr><td>{{ $log->created_at->format('d M Y H:i:s') }}</td><td>{{ $log->actor?->name ?? 'System / unknown' }}</td><td>{{ $log->action }}</td><td>{{ $log->subject_type }} #{{ $log->subject_id }}</td><td><code>{{ json_encode($log->context, JSON_UNESCAPED_UNICODE) }}</code></td><td>{{ $log->ip_address }}<br><small>{{ $log->user_agent }}</small></td></tr>@empty<tr><td colspan="6">Belum ada aktivitas.</td></tr>@endforelse
</tbody></table>{{ $logs->links() }}</div></div>
@endsection
