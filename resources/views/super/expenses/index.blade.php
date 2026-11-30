@extends('layouts.superadmin')
@section('title', 'Approval Pengeluaran')
@section('content')
<div class="card"><div class="card-body table-responsive"><table class="table table-striped"><thead><tr><th>Tanggal / Kode</th><th>Pengajuan</th><th>Nominal</th><th>Petugas</th><th>Bukti</th><th>Keputusan</th></tr></thead><tbody>
@forelse($expenses as $expense)<tr><td>{{ $expense->expense_date->format('d M Y') }}<br>{{ $expense->expense_number }}</td><td>{{ $expense->category }}<br>{{ $expense->description }}</td><td>Rp {{ number_format($expense->amount, 0, ',', '.') }}</td><td>{{ $expense->creator?->name }}</td><td>@if($expense->receipt_path)<a href="{{ route('accounting.expenses.receipt', $expense) }}">Lihat bukti</a>@else—@endif</td><td>
<form method="POST" action="{{ route('super.expenses.decision', [$expense, 'approve']) }}" class="mb-1">@csrf<input class="form-control form-control-sm mb-1" name="note" maxlength="1000" placeholder="Catatan approval"><button class="btn btn-sm btn-success">Setujui &amp; posting jurnal</button></form>
<form method="POST" action="{{ route('super.expenses.decision', [$expense, 'reject']) }}">@csrf<input class="form-control form-control-sm mb-1" name="note" required minlength="5" maxlength="1000" placeholder="Alasan penolakan"><button class="btn btn-sm btn-danger">Tolak</button></form>
</td></tr>@empty<tr><td colspan="6" class="text-center">Tidak ada pengeluaran yang menunggu approval.</td></tr>@endforelse
</tbody></table>{{ $expenses->links() }}</div></div>
@endsection
