@extends('layouts.adminlte')
@section('title', 'Paket')
@section('content')
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<div class="card"><div class="card-header"><h3 class="card-title">{{ $editing ? 'Edit Paket' : 'Tambah Paket' }}</h3></div>
    @include('admin.packages._form', ['package' => null, 'action' => route('admin.packages.store'), 'updating' => false])
</div>
@if($editing)
    <div class="card"><div class="card-header"><h3 class="card-title">Perbarui {{ $editing->name }}</h3></div>
        @include('admin.packages._form', ['package' => $editing, 'action' => route('admin.packages.update', $editing), 'updating' => true])
    </div>
@endif
<div class="card"><div class="card-header"><h3 class="card-title">Daftar Paket</h3></div><div class="card-body table-responsive">
    <table class="table table-striped"><thead><tr><th>Nama</th><th>Harga</th><th>Kuota</th><th>Durasi</th><th>Fitur</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
    @forelse($packages as $package)
        <tr><td>{{ $package->name }} @if($package->is_featured)<span class="badge badge-warning">Featured</span>@endif</td><td>{{ \App\Support\Format::rupiah($package->price) }} @if($package->promotional_price)<br><small>Promo {{ \App\Support\Format::rupiah($package->promotional_price) }}</small>@endif</td><td>{{ $package->invitation_quota }} undangan / {{ $package->guest_quota }} tamu / {{ $package->gallery_quota }} foto</td><td>{{ $package->duration_days ? $package->duration_days.' hari' : 'Tanpa batas' }}</td><td>{{ $package->features->pluck('name')->implode(', ') }}</td><td>{{ $package->is_active ? 'Aktif' : 'Nonaktif' }}</td><td>
            <a class="btn btn-xs btn-outline-admin" href="{{ route('admin.packages.index', ['edit' => $package->id]) }}">Edit</a>
            <form method="POST" action="{{ route('admin.packages.destroy', $package) }}" class="d-inline" onsubmit="return confirm('Hapus paket ini?')">@csrf @method('DELETE')<button class="btn btn-xs btn-outline-danger">Hapus</button></form>
        </td></tr>
    @empty<tr><td colspan="7" class="text-center">Belum ada paket.</td></tr>@endforelse
    </tbody></table>{{ $packages->links() }}
</div></div>
@endsection
