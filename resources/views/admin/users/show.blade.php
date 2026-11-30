@extends('layouts.adminlte')
@section('title', 'Detail User')
@section('content')
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<div class="row">
    <div class="col-lg-4">
        <div class="card"><div class="card-header"><h3 class="card-title">Profil</h3></div><div class="card-body">
            <h4>{{ $user->name }}</h4><p class="mb-1">{{ $user->email }}</p><p>{{ $user->whatsapp ?: 'WhatsApp belum diisi' }}</p>
            <p>Role: @foreach($user->getRoleNames() as $role)<span class="badge badge-light">{{ $role }}</span> @endforeach</p>
            <p>Bergabung: {{ $user->created_at->format('d M Y H:i') }}</p>
            <p>Verifikasi: {{ $user->email_verified_at?->format('d M Y') ?? 'Belum diverifikasi' }}</p>
            <form method="POST" action="{{ route('admin.users.password-reset', $user) }}">@csrf<button class="btn btn-outline-admin btn-block">Kirim tautan reset password</button></form>
            @unless(auth()->user()->is($user))
                <form method="POST" action="{{ route('admin.users.status', $user) }}" class="mt-3">
                    @csrf @method('PATCH')
                    <select class="form-control" name="action"><option value="activate">Aktifkan</option><option value="deactivate">Nonaktifkan</option><option value="suspend">Suspend</option></select>
                    <input class="form-control mt-2" name="reason" placeholder="Alasan suspend (jika diperlukan)">
                    <button class="btn btn-admin btn-block mt-2">Ubah status</button>
                </form>
            @endunless
            @if($user->suspension_reason)<div class="alert alert-warning mt-3 mb-0">Alasan suspend: {{ $user->suspension_reason }}</div>@endif
        </div></div>
    </div>
    <div class="col-lg-8">
        <div class="card"><div class="card-header"><h3 class="card-title">Riwayat Transaksi</h3></div><div class="card-body table-responsive"><table class="table table-sm"><thead><tr><th>Invoice</th><th>Status</th><th>Total</th><th></th></tr></thead><tbody>
            @forelse($orders as $order)<tr><td>{{ $order->invoice_number }}</td><td>{{ $order->status->value }}</td><td>{{ \App\Support\Format::rupiah($order->total) }}</td><td><a href="{{ route('admin.transactions.show', $order) }}">Detail</a></td></tr>@empty<tr><td colspan="4">Belum ada transaksi.</td></tr>@endforelse
        </tbody></table>{{ $orders->links() }}</div></div>
        <div class="card"><div class="card-header"><h3 class="card-title">Undangan</h3></div><div class="card-body table-responsive"><table class="table table-sm"><thead><tr><th>Nama</th><th>Template</th><th>Status</th><th>Dibuat</th></tr></thead><tbody>
            @forelse($invitations as $invitation)<tr><td>{{ $invitation->title }}</td><td>{{ $invitation->template?->name ?? '-' }}</td><td>{{ $invitation->status->value }}</td><td>{{ $invitation->created_at->format('d M Y') }}</td></tr>@empty<tr><td colspan="4">Belum ada undangan.</td></tr>@endforelse
        </tbody></table>{{ $invitations->links() }}</div></div>
    </div>
</div>
<div class="card"><div class="card-header"><h3 class="card-title">Aktivitas Admin terkait user</h3></div><div class="card-body table-responsive"><table class="table table-sm"><thead><tr><th>Waktu</th><th>Admin</th><th>Aksi</th><th>IP</th></tr></thead><tbody>
    @forelse($activity as $log)<tr><td>{{ $log->created_at->format('d M Y H:i:s') }}</td><td>{{ $log->actor?->name ?? 'Akun dihapus' }}</td><td>{{ $log->action }}</td><td>{{ $log->ip_address }}</td></tr>@empty<tr><td colspan="4">Belum ada log terkait.</td></tr>@endforelse
</tbody></table>{{ $activity->links() }}</div></div>
@endsection
