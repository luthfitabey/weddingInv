@extends('layouts.adminlte')
@section('title', 'Voucher')
@section('content')
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<div class="card"><div class="card-header"><h3 class="card-title">{{ $editing ? 'Edit Voucher' : 'Buat Voucher' }}</h3></div>
    @include('admin.vouchers._form', ['voucher' => null, 'action' => route('admin.vouchers.store'), 'updating' => false])
</div>
@if($editing)
    <div class="card"><div class="card-header"><h3 class="card-title">Perbarui {{ $editing->code }}</h3></div>
        @include('admin.vouchers._form', ['voucher' => $editing, 'action' => route('admin.vouchers.update', $editing), 'updating' => true])
    </div>
@endif
<div class="card"><div class="card-header"><h3 class="card-title">Daftar Voucher</h3></div><div class="card-body table-responsive">
    <table class="table table-striped"><thead><tr><th>Kode</th><th>Diskon</th><th>Periode</th><th>Penggunaan / kuota</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
    @forelse($vouchers as $voucher)
        <tr><td><strong>{{ $voucher->code }}</strong></td><td>{{ $voucher->type === 'percentage' ? $voucher->value.'%' : \App\Support\Format::rupiah($voucher->value) }} @if($voucher->maximum_discount)<small>(maks {{ \App\Support\Format::rupiah($voucher->maximum_discount) }})</small>@endif</td><td>{{ $voucher->starts_at?->format('d M Y') ?? 'Sekarang' }} – {{ $voucher->expires_at?->format('d M Y') ?? 'Tanpa akhir' }}</td><td>{{ $voucher->used_count + $voucher->reserved_count }} / {{ $voucher->quota ?? '∞' }}<br><small>Per user: {{ $voucher->per_user_limit ?? '∞' }}</small></td><td>{{ $voucher->is_active ? 'Aktif' : 'Nonaktif' }}</td><td>
            <a class="btn btn-xs btn-outline-admin" href="{{ route('admin.vouchers.index', ['edit' => $voucher->id]) }}">Edit</a>
            <form method="POST" action="{{ route('admin.vouchers.destroy', $voucher) }}" class="d-inline" onsubmit="return confirm('Hapus voucher?')">@csrf @method('DELETE')<button class="btn btn-xs btn-outline-danger">Hapus</button></form>
        </td></tr>
    @empty<tr><td colspan="6" class="text-center">Belum ada voucher.</td></tr>@endforelse
    </tbody></table>{{ $vouchers->links() }}
</div></div>
@endsection
