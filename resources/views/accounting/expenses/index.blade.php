@extends('layouts.accounting')
@section('title', 'Pengeluaran')
@section('content')
<div class="card"><div class="card-header"><h3 class="card-title">Tambah Pengeluaran</h3></div><div class="card-body">
<form method="POST" action="{{ route('accounting.expenses.store') }}" enctype="multipart/form-data">@csrf
    <div class="form-row"><div class="form-group col-md-3"><label>Kategori</label><input class="form-control" name="category" required maxlength="120" value="{{ old('category') }}"></div><div class="form-group col-md-3"><label>Nominal (Rp)</label><input class="form-control" type="number" min="1" name="amount" required value="{{ old('amount') }}"></div><div class="form-group col-md-3"><label>Tanggal</label><input class="form-control" type="date" name="expense_date" required max="{{ today()->toDateString() }}" value="{{ old('expense_date', today()->toDateString()) }}"></div><div class="form-group col-md-3"><label>Bukti (PDF/JPG/PNG, maks 5 MB)</label><input class="form-control-file" type="file" name="receipt" accept=".pdf,.jpg,.jpeg,.png"></div></div>
    <div class="form-group"><label>Deskripsi</label><textarea class="form-control" name="description" rows="2" required>{{ old('description') }}</textarea></div><button class="btn btn-success">Simpan untuk Approval</button>
</form></div></div>
<div class="card"><div class="card-body table-responsive"><form class="form-inline mb-3"><label class="mr-2">Status</label><select class="form-control mr-2" name="status"><option value="">Semua</option>@foreach(['pending','approved','rejected','cancelled'] as $status)<option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ ucfirst($status) }}</option>@endforeach</select><button class="btn btn-outline-secondary">Filter</button></form>
<table class="table table-striped"><thead><tr><th>Tanggal</th><th>Referensi / Kategori</th><th>Deskripsi</th><th>Nominal</th><th>Status</th><th>Bukti &amp; Aksi</th></tr></thead><tbody>
@forelse($expenses as $expense)<tr><td>{{ $expense->expense_date->format('d M Y') }}</td><td>{{ $expense->expense_number }}<br>{{ $expense->category }}</td><td>{{ $expense->description }}<br><small>Petugas: {{ $expense->creator?->name }}</small></td><td>Rp {{ number_format($expense->amount, 0, ',', '.') }}</td><td>{{ ucfirst($expense->status) }}</td><td>
    @if($expense->receipt_path)<a class="btn btn-sm btn-outline-secondary" href="{{ route('accounting.expenses.receipt', $expense) }}">Bukti</a>@endif
    @if($expense->status === 'pending')
        <details class="mt-2"><summary>Edit</summary><form method="POST" action="{{ route('accounting.expenses.update', $expense) }}" enctype="multipart/form-data" class="mt-2">@csrf @method('PUT')
            <input class="form-control form-control-sm mb-1" name="category" required value="{{ $expense->category }}">
            <input class="form-control form-control-sm mb-1" type="number" min="1" name="amount" required value="{{ $expense->amount }}">
            <input class="form-control form-control-sm mb-1" type="date" name="expense_date" required value="{{ $expense->expense_date->toDateString() }}">
            <textarea class="form-control form-control-sm mb-1" name="description" required>{{ $expense->description }}</textarea>
            <input class="form-control-file mb-1" type="file" name="receipt" accept=".pdf,.jpg,.jpeg,.png">
            <button class="btn btn-sm btn-primary">Simpan perubahan</button>
        </form></details>
        <form method="POST" action="{{ route('accounting.expenses.cancel', $expense) }}" class="mt-2">@csrf<input class="form-control form-control-sm mb-1" name="reason" value="Dibatalkan oleh accounting" required minlength="5"><button class="btn btn-sm btn-outline-danger" onclick="return confirm('Batalkan pengeluaran ini?')">Batalkan</button></form>
    @endif
</td></tr>
@empty<tr><td colspan="6" class="text-center">Belum ada pengeluaran.</td></tr>@endforelse
</tbody></table>{{ $expenses->links() }}</div></div>
@endsection
