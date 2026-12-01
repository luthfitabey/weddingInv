@extends('layouts.adminlte')
@section('title', 'Detail Transaksi')
@section('content')
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<div class="row">
    <div class="col-lg-7">
        <div class="card"><div class="card-header"><h3 class="card-title">Order {{ $order->invoice_number }}</h3><a class="btn btn-sm btn-outline-admin float-right" href="{{ route('admin.transactions.invoice', $order) }}">Lihat Invoice</a></div><div class="card-body">
            <dl class="row"><dt class="col-sm-4">Gateway Order ID</dt><dd class="col-sm-8">{{ $order->gateway_order_id }}</dd><dt class="col-sm-4">Pelanggan</dt><dd class="col-sm-8">{{ $order->user?->name }} ({{ $order->user?->email }})</dd><dt class="col-sm-4">Status</dt><dd class="col-sm-8">{{ $order->status->value }}</dd><dt class="col-sm-4">Dibuat</dt><dd class="col-sm-8">{{ $order->created_at->format('d M Y H:i:s') }}</dd><dt class="col-sm-4">Dibayar</dt><dd class="col-sm-8">{{ $order->paid_at?->format('d M Y H:i:s') ?? '-' }}</dd></dl>
            <table class="table"><thead><tr><th>Produk snapshot</th><th>Harga</th><th>Qty</th><th>Total</th></tr></thead><tbody>
                @foreach($order->items as $item)<tr><td>{{ $item->name }}<br><small>{{ $item->product_type }} · {{ $item->product_snapshot['slug'] ?? '' }}</small></td><td>{{ \App\Support\Format::rupiah($item->unit_price) }}</td><td>{{ $item->quantity }}</td><td>{{ \App\Support\Format::rupiah($item->unit_price * $item->quantity) }}</td></tr>@endforeach
            </tbody><tfoot><tr><th colspan="3">Subtotal</th><td>{{ \App\Support\Format::rupiah($order->subtotal) }}</td></tr><tr><th colspan="3">Diskon</th><td>-{{ \App\Support\Format::rupiah($order->discount) }}</td></tr><tr><th colspan="3">Total dibayar</th><td><strong>{{ \App\Support\Format::rupiah($order->total) }}</strong></td></tr></tfoot></table>
        </div></div>
        <div class="card"><div class="card-header"><h3 class="card-title">Riwayat Status Order</h3></div><div class="card-body"><ul class="list-group list-group-flush">
            @forelse($order->statusHistories as $history)<li class="list-group-item"><strong>{{ $history->previous_status ?? 'baru' }} → {{ $history->new_status }}</strong> · {{ $history->source }}<br><small>{{ $history->created_at->format('d M Y H:i:s') }} · {{ $history->actor?->name ?? 'Sistem' }}</small>@if($history->note)<p class="mb-0">{{ $history->note }}</p>@endif</li>@empty<li class="list-group-item">Belum ada riwayat status.</li>@endforelse
        </ul></div></div>
    </div>
    <div class="col-lg-5">
        @foreach($order->payments as $payment)
            <div class="card"><div class="card-header"><h3 class="card-title">Pembayaran #{{ $payment->id }}</h3></div><div class="card-body">
                <p>Metode: {{ strtoupper($payment->method) }}<br>Status: {{ $payment->status->value }}<br>Transaksi gateway: {{ $payment->gateway_transaction_id ?: '-' }}<br>Diverifikasi: {{ $payment->verified_at?->format('d M Y H:i:s') ?? '-' }}<br>Petugas: {{ $payment->verifier?->name ?? '-' }}</p>
                @if($payment->method === 'manual')
                    @if($payment->proof_path)<a class="btn btn-outline-admin btn-block mb-2" href="{{ route('admin.payments.proof', $payment) }}">Lihat bukti pembayaran privat</a>@else<p class="text-muted">Bukti pembayaran belum tersedia.</p>@endif
                    @if($payment->rejection_reason)<div class="alert alert-warning">Alasan penolakan: {{ $payment->rejection_reason }}</div>@endif
                    @if($payment->status->value === 'pending_verification' && $order->status->value === 'pending' && $payment->proof_path)
                        <form method="POST" action="{{ route('admin.payments.verify', $payment) }}" class="mb-2">@csrf<button class="btn btn-success btn-block" onclick="return confirm('Verifikasi pembayaran ini?')">Verifikasi Pembayaran</button></form>
                        <form method="POST" action="{{ route('admin.payments.reject', $payment) }}">@csrf<label>Alasan penolakan<textarea class="form-control" name="reason" minlength="5" maxlength="1000" required></textarea></label><button class="btn btn-danger btn-block mt-2">Tolak Pembayaran</button></form>
                    @endif
                @endif
            </div></div>
            <div class="card"><div class="card-header"><h3 class="card-title">Riwayat Pembayaran</h3></div><div class="card-body"><ul class="list-group list-group-flush">
                @forelse($payment->logs as $log)<li class="list-group-item"><strong>{{ $log->event }}</strong><br><small>{{ $log->created_at->format('d M Y H:i:s') }}</small></li>@empty<li class="list-group-item">Belum ada event pembayaran.</li>@endforelse
            </ul></div></div>
        @endforeach
    </div>
</div>
@endsection
