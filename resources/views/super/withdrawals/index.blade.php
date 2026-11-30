@extends('layouts.superadmin')
@section('title', 'Approval Withdrawal')
@section('content')
<form class="form-inline mb-3"><label class="mr-2">Status</label><select class="form-control mr-2" name="status"><option value="">Semua</option>@foreach(['pending','approved','rejected','processing','paid'] as $status)<option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ ucfirst($status) }}</option>@endforeach</select><button class="btn btn-outline-secondary">Filter</button></form>
<div class="card"><div class="card-body table-responsive"><table class="table table-striped"><thead><tr><th>Permintaan</th><th>Pemohon</th><th>Rekening</th><th>Nominal</th><th>Status / Catatan</th><th>Keputusan / Riwayat</th></tr></thead><tbody>
@forelse($withdrawals as $withdrawal)<tr><td>{{ $withdrawal->withdrawal_number }}<br>{{ $withdrawal->created_at->format('d M Y H:i') }}<br>{{ $withdrawal->request_note }}</td><td>{{ $withdrawal->requester?->name }}<br>{{ $withdrawal->requester?->email }}</td><td>{{ $withdrawal->bank_name }}<br>{{ $withdrawal->account_name }}<br>{{ $withdrawal->masked_account_number }}</td><td>Rp {{ number_format($withdrawal->amount, 0, ',', '.') }}</td><td>{{ ucfirst($withdrawal->status) }}<br>{{ $withdrawal->approval_note }}@if($withdrawal->proof_path)<br><a href="{{ route('super.withdrawals.proof', $withdrawal) }}">Lihat bukti transfer</a>@endif</td><td>
@if($withdrawal->status === 'pending')
<form method="POST" action="{{ route('super.withdrawals.approve', $withdrawal) }}" class="mb-1">@csrf<input class="form-control form-control-sm mb-1" name="note" maxlength="1000" placeholder="Catatan approval"><button class="btn btn-sm btn-success">Setujui</button></form>
<form method="POST" action="{{ route('super.withdrawals.reject', $withdrawal) }}">@csrf<input class="form-control form-control-sm mb-1" name="note" required minlength="5" placeholder="Alasan penolakan"><button class="btn btn-sm btn-danger">Tolak</button></form>
@elseif($withdrawal->status === 'approved')
<form method="POST" action="{{ route('super.withdrawals.processing', $withdrawal) }}">@csrf<input class="form-control form-control-sm mb-1" name="note" placeholder="Catatan"><button class="btn btn-sm btn-primary">Mulai proses</button></form>
@elseif($withdrawal->status === 'processing')
<form method="POST" action="{{ route('super.withdrawals.paid', $withdrawal) }}" enctype="multipart/form-data">@csrf<input class="form-control-file mb-1" type="file" name="proof" accept=".pdf,.jpg,.jpeg,.png" required><input class="form-control form-control-sm mb-1" name="note" placeholder="Catatan transfer"><button class="btn btn-sm btn-success">Tandai paid</button></form>
@endif
@foreach($withdrawal->history as $history)<div><small>{{ $history->created_at->format('d/m H:i') }} · {{ $history->actor?->name ?? 'Pemohon' }}: {{ $history->new_status }} — {{ $history->note }}</small></div>@endforeach
</td></tr>
@empty<tr><td colspan="6" class="text-center">Tidak ada pengajuan penarikan.</td></tr>@endforelse
</tbody></table>{{ $withdrawals->links() }}</div></div>
@endsection
