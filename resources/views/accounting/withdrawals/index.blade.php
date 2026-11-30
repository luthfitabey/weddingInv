@extends('layouts.accounting')
@section('title', 'Penarikan Dana')
@section('content')
<div class="alert alert-info">Saldo tersedia: <strong>Rp {{ number_format($availableBalance, 0, ',', '.') }}</strong>. Pengajuan pending/approved/processing mengurangi saldo tersedia.</div>
<div class="card"><div class="card-header"><h3 class="card-title">Ajukan Penarikan</h3></div><div class="card-body">
<form method="POST" action="{{ route('accounting.withdrawals.store') }}">@csrf
    <div class="form-row"><div class="form-group col-md-3"><label>Nominal</label><input class="form-control" type="number" min="1" max="{{ max(0, $availableBalance) }}" name="amount" required></div><div class="form-group col-md-3"><label>Bank</label><input class="form-control" name="bank_name" maxlength="120" required></div><div class="form-group col-md-3"><label>Nama pemilik rekening</label><input class="form-control" name="account_name" maxlength="150" required></div><div class="form-group col-md-3"><label>Nomor rekening</label><input class="form-control" name="bank_account_number" inputmode="numeric" required></div></div>
    <div class="form-group"><label>Catatan</label><input class="form-control" name="request_note" maxlength="1000"></div><button class="btn btn-success" @disabled($availableBalance < 1)>Kirim pengajuan</button>
</form></div></div>
<div class="card"><div class="card-body table-responsive"><table class="table table-striped"><thead><tr><th>Tanggal / Kode</th><th>Rekening</th><th>Nominal</th><th>Status</th><th>Riwayat</th><th>Aksi</th></tr></thead><tbody>
@forelse($withdrawals as $withdrawal)<tr><td>{{ $withdrawal->created_at->format('d M Y H:i') }}<br>{{ $withdrawal->withdrawal_number }}</td><td>{{ $withdrawal->bank_name }}<br>{{ $withdrawal->account_name }}<br>{{ $withdrawal->masked_account_number }}</td><td>Rp {{ number_format($withdrawal->amount, 0, ',', '.') }}</td><td>{{ ucfirst($withdrawal->status) }}<br><small>{{ $withdrawal->approval_note }}</small></td><td>@foreach($withdrawal->history as $history)<div><small>{{ $history->created_at->format('d/m H:i') }} · {{ $history->actor?->name ?? 'Pemohon' }}: {{ $history->new_status }} {{ $history->note }}</small></div>@endforeach</td><td>@if($withdrawal->status === 'pending')<form method="POST" action="{{ route('accounting.withdrawals.cancel', $withdrawal) }}">@csrf<button class="btn btn-sm btn-outline-danger">Batalkan</button></form>@endif</td></tr>
@empty<tr><td colspan="6" class="text-center">Belum ada permintaan penarikan.</td></tr>@endforelse
</tbody></table>{{ $withdrawals->links() }}</div></div>
@endsection
