@extends('layouts.adminlte')
@section('title', 'Dashboard Admin')
@section('content')
<form method="GET" class="form-inline mb-3">
    <label for="period" class="mr-2">Periode grafik</label>
    <select id="period" name="period" class="form-control mr-2">
        @foreach(['7d' => '7 hari', '30d' => '30 hari', '90d' => '90 hari', '12m' => '12 bulan'] as $value => $label)
            <option value="{{ $value }}" @selected($period === $value)>{{ $label }}</option>
        @endforeach
    </select>
    <button class="btn btn-admin">Terapkan</button>
</form>
<div class="row">
    @foreach([
        ['Total User', $stats['users'], 'fa-users', 'small-box-gold'],
        ['User Aktif', $stats['active_users'], 'fa-user-check', 'small-box-sage'],
        ['Total Undangan', $stats['invitations'], 'fa-envelope-open-text', 'small-box-blue'],
        ['Dipublikasikan', $stats['published_invitations'], 'fa-globe', 'small-box-rose'],
        ['Total Template', $stats['templates'], 'fa-window-maximize', 'small-box-gold'],
        ['Template Terjual', $stats['template_sales'], 'fa-cart-shopping', 'small-box-sage'],
        ['Total Paket', $stats['packages'], 'fa-box', 'small-box-blue'],
        ['Total Transaksi', $stats['orders'], 'fa-receipt', 'small-box-gold'],
        ['Transaksi Pending', $stats['pending_orders'], 'fa-hourglass-half', 'small-box-sage'],
        ['Transaksi Berhasil', $stats['paid_orders'], 'fa-check-circle', 'small-box-blue'],
        ['Total Pendapatan', \App\Support\Format::rupiah($stats['revenue']), 'fa-coins', 'small-box-rose'],
    ] as [$label, $value, $icon, $color])
        <div class="col-6 col-lg-3"><div class="small-box {{ $color }}"><div class="inner"><h3>{{ $value }}</h3><p>{{ $label }}</p></div><div class="icon"><i class="fas {{ $icon }}"></i></div></div></div>
    @endforeach
</div>
<div class="row">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header"><h3 class="card-title">Transaksi dan Pendaftaran</h3></div>
            <div class="card-body"><canvas id="adminTrends" height="120"></canvas></div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header"><h3 class="card-title">Template Populer (transaksi berhasil)</h3></div>
            <div class="card-body p-0"><table class="table table-striped mb-0"><tbody>
                @forelse($topTemplates as $item)
                    <tr><td>{{ $item->template?->name ?? 'Template dihapus' }}</td><td class="text-right">{{ $item->sales }}</td></tr>
                @empty
                    <tr><td class="text-center text-muted">Belum ada transaksi berhasil.</td></tr>
                @endforelse
            </tbody></table></div>
        </div>
        <div class="info-box"><span class="info-box-icon bg-light"><i class="fas fa-coins"></i></span><div class="info-box-content"><span class="info-box-text">Pendapatan periode ini</span><span class="info-box-number">{{ \App\Support\Format::rupiah($stats['period_revenue']) }}</span></div></div>
    </div>
</div>
<div class="card">
    <div class="card-header"><h3 class="card-title">Aktivitas Admin Terbaru</h3></div>
    <div class="card-body p-0">
        <table class="table table-striped mb-0">
            <thead><tr><th>Admin</th><th>Aktivitas</th><th>Waktu</th></tr></thead>
            <tbody>
                @forelse($recentActivity as $activity)
                    <tr>
                        <td>{{ $activity->actor?->name ?? 'Sistem' }}</td>
                        <td>{{ $activity->action }}</td>
                        <td>{{ $activity->created_at?->format('d M Y H:i') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="text-center text-muted">Belum ada aktivitas admin.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@push('scripts')
<script>
const trends = @json($chart);
new Chart(document.getElementById('adminTrends'), {
    type: 'line',
    data: { labels: trends.labels, datasets: [
        { label: 'Pendapatan (Rp)', data: trends.revenue, yAxisID: 'revenue', borderColor: '#b08d57', tension: .25 },
        { label: 'Pendaftaran user', data: trends.registrations, yAxisID: 'users', borderColor: '#5d8a78', tension: .25 }
    ]},
    options: { responsive: true, interaction: { mode: 'index', intersect: false }, scales: {
        revenue: { type: 'linear', position: 'left', beginAtZero: true },
        users: { type: 'linear', position: 'right', beginAtZero: true, grid: { drawOnChartArea: false } }
    }}
});
</script>
@endpush
@endsection
