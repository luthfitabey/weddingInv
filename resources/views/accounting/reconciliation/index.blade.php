@extends('layouts.accounting')
@section('title', 'Rekonsiliasi')
@section('content')
<div class="card"><div class="card-header"><h3 class="card-title">Jalankan rekonsiliasi order, payment Midtrans/manual, dan ledger</h3></div><div class="card-body">
<form method="POST" action="{{ route('accounting.reconciliation.run') }}">@csrf<div class="form-row"><div class="form-group col-md-3"><label>Dari</label><input class="form-control" type="date" name="from" required value="{{ old('from', now()->startOfMonth()->toDateString()) }}"></div><div class="form-group col-md-3"><label>Sampai</label><input class="form-control" type="date" name="to" required value="{{ old('to', today()->toDateString()) }}"></div><div class="form-group col-md-4"><label>Catatan pemeriksaan</label><input class="form-control" name="notes" maxlength="2000"></div><div class="form-group col-md-2 d-flex align-items-end"><button class="btn btn-success mb-0">Jalankan</button></div></div></form>
</div></div>
<div class="row"><div class="col-lg-4"><div class="card"><div class="card-header"><h3 class="card-title">Riwayat pemeriksaan</h3></div><div class="list-group list-group-flush">
@forelse($runs as $history)<a class="list-group-item list-group-item-action" href="{{ route('accounting.reconciliation', ['run' => $history->id]) }}">#{{ $history->id }} · {{ $history->period_start->format('d/m/Y') }}—{{ $history->period_end->format('d/m/Y') }}<span class="badge badge-{{ $history->status === 'clean' ? 'success' : 'warning' }} float-right">{{ $history->status }}</span><br><small>{{ $history->exception_count }} pengecualian · {{ $history->checked_at->format('d M H:i') }}</small></a>
@empty<div class="p-3 text-muted">Belum ada rekonsiliasi.</div>@endforelse
</div>{{ $runs->links() }}</div></div>
<div class="col-lg-8">@if($run)<div class="card"><div class="card-header"><h3 class="card-title">Hasil #{{ $run->id }} — {{ ucfirst($run->status) }}</h3></div><div class="card-body"><p>Periode {{ $run->period_start->format('d M Y') }} hingga {{ $run->period_end->format('d M Y') }} · Cocok {{ $run->matched_count }} · Selisih {{ $run->exception_count }}</p><p>{{ $run->notes }}</p>
<table class="table table-sm table-striped"><thead><tr><th>Sumber</th><th>Referensi</th><th>Diharapkan</th><th>Ledger</th><th>Selisih</th><th>Status / Catatan</th></tr></thead><tbody>
@forelse($run->items as $item)<tr><td>{{ $item->source_type }}</td><td>{{ $item->reference }}</td><td>Rp {{ number_format($item->expected_amount, 0, ',', '.') }}</td><td>Rp {{ number_format($item->actual_amount, 0, ',', '.') }}</td><td>Rp {{ number_format($item->difference, 0, ',', '.') }}</td><td>{{ $item->status }}<br>{{ $item->note }}
@if($item->status === 'unmatched')<form method="POST" action="{{ route('accounting.reconciliation.review', $item) }}" class="mt-1">@csrf @method('PATCH')<input class="form-control form-control-sm mb-1" name="note" required minlength="5" maxlength="2000" placeholder="Catatan penelaahan"><button class="btn btn-xs btn-outline-primary">Tandai ditelaah</button></form>@endif
</td></tr>@empty<tr><td colspan="6">Semua transaksi konsisten; tidak ada selisih yang ditemukan.</td></tr>@endforelse
</tbody></table><small>Rekonsiliasi hanya mendeteksi dan mencatat selisih; tidak mengubah order, payment, atau jurnal.</small></div></div>@endif</div></div>
@endsection
