@extends('layouts.accounting')
@section('title', 'Pendapatan')
@section('content')
<form class="card card-body mb-3"><div class="form-row align-items-end"><div class="form-group col-md-4 mb-0"><label>Dari</label><input class="form-control" type="date" name="from" value="{{ $filters['from'] }}"></div><div class="form-group col-md-4 mb-0"><label>Sampai</label><input class="form-control" type="date" name="to" value="{{ $filters['to'] }}"></div><div class="col-md-4"><button class="btn btn-success">Filter</button> <a class="btn btn-outline-success" href="{{ route('accounting.revenue.export', request()->query() + ['type' => 'revenue']) }}">Export Excel</a></div></div></form>
<div class="card"><div class="card-body table-responsive"><table class="table table-striped"><thead><tr><th>Tanggal</th><th>Jurnal</th><th>Order</th><th>Sumber</th><th>Nominal</th><th>Status</th></tr></thead><tbody>
@forelse($journals as $journal)
    @php($revenueLines = $journal->lines->where('account.code', '4000'))
    <tr><td>{{ $journal->transaction_date->format('d M Y') }}</td><td><a href="{{ route('accounting.revenue.show', $journal) }}">{{ $journal->journal_number }}</a></td><td>{{ $journal->description }}<br><small>{{ $journal->metadata['invoice_number'] ?? '' }}</small></td><td>{{ $journal->metadata['payment_method'] ?? $journal->reference_type }} · #{{ $journal->reference_id }}</td><td>Rp {{ number_format($revenueLines->sum('credit') - $revenueLines->sum('debit'), 0, ',', '.') }}</td><td>{{ $journal->status }}</td></tr>
@empty<tr><td colspan="6" class="text-center">Belum ada pendapatan terposting pada periode ini.</td></tr>@endforelse
</tbody></table>{{ $journals->links() }}</div></div>
@endsection
