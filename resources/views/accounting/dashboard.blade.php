@extends('layouts.accounting')
@section('title', 'Dashboard Keuangan')
@section('content')
<form class="card card-body mb-3"><div class="form-row align-items-end"><div class="form-group col-md-4 mb-0"><label>Dari</label><input class="form-control" type="date" name="from" value="{{ $filters['from'] }}"></div><div class="form-group col-md-4 mb-0"><label>Sampai</label><input class="form-control" type="date" name="to" value="{{ $filters['to'] }}"></div><div class="col-md-4"><button class="btn btn-success">Terapkan</button></div></div></form>
<div class="row">
    @foreach([['Total Pendapatan',$stats['revenue']],['Pendapatan Bersih',$stats['net_revenue']],['Total Pengeluaran',$stats['expenses']],['Saldo Tersedia',$stats['available']],['Saldo Tertahan',$stats['held']],['Total Withdrawal',$stats['withdrawn']],['Withdrawal Pending',$stats['pending_withdrawals']],['Order Tercatat',$stats['paid_orders']]] as [$label,$value])
        <div class="col-sm-6 col-xl-3"><div class="small-box bg-white"><div class="inner"><p>{{ $label }}</p><h4>{{ is_numeric($value) && $label !== 'Withdrawal Pending' && $label !== 'Order Tercatat' ? 'Rp '.number_format($value, 0, ',', '.') : $value }}</h4></div><div class="icon"><i class="fas fa-coins text-success"></i></div></div></div>
    @endforeach
</div>
<div class="card"><div class="card-header"><h3 class="card-title">Pendapatan dan Pengeluaran dari Ledger</h3></div><div class="card-body"><canvas id="finance-chart" height="100"></canvas></div></div>
@push('scripts')
<script>
const financeData = @json($chart);
new Chart(document.getElementById('finance-chart'), {
    type: 'bar',
    data: { labels: financeData.labels, datasets: [
        { label: 'Pendapatan', data: financeData.revenues, backgroundColor: '#52795a' },
        { label: 'Pengeluaran', data: financeData.expenses, backgroundColor: '#b96d6d' }
    ] },
    options: { responsive: true, scales: { y: { beginAtZero: true } } }
});
</script>
@endpush
@endsection
