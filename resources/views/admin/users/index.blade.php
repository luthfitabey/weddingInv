@extends('layouts.adminlte')
@section('title', 'Manajemen User')
@section('content')
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<div class="card">
    <div class="card-header"><h3 class="card-title">Daftar User</h3></div>
    <div class="card-body">
        <form method="GET" class="form-row mb-3">
            <div class="col-md-5"><input class="form-control" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Cari nama, email, WhatsApp"></div>
            <div class="col-md-3"><select class="form-control" name="role"><option value="">Semua role</option>@foreach($roles as $role)<option value="{{ $role->name }}" @selected(($filters['role'] ?? '') === $role->name)>{{ $role->name }}</option>@endforeach</select></div>
            <div class="col-md-2"><select class="form-control" name="status"><option value="">Semua status</option>@foreach(['active'=>'Aktif','inactive'=>'Nonaktif','suspended'=>'Suspend'] as $key=>$label)<option value="{{ $key }}" @selected(($filters['status'] ?? '') === $key)>{{ $label }}</option>@endforeach</select></div>
            <div class="col-md-2"><button class="btn btn-admin btn-block">Filter</button></div>
        </form>
        <div class="table-responsive"><table class="table table-striped">
            <thead><tr><th>Nama</th><th>Email</th><th>Role</th><th>Status</th><th>Bergabung</th><th>Aksi</th></tr></thead>
            <tbody>
            @forelse($users as $user)
                <tr>
                    <td>{{ $user->name }}</td><td>{{ $user->email }}</td>
                    <td>@foreach($user->getRoleNames() as $role)<span class="badge badge-light">{{ $role }}</span> @endforeach</td>
                    <td><span class="badge {{ $user->suspended_at ? 'badge-danger' : ($user->is_active ? 'badge-success' : 'badge-secondary') }}">{{ $user->suspended_at ? 'Suspend' : ($user->is_active ? 'Aktif' : 'Nonaktif') }}</span></td>
                    <td>{{ $user->created_at->format('d M Y') }}</td>
                    <td><a class="btn btn-xs btn-outline-admin" href="{{ route('admin.users.show', $user) }}">Detail</a></td>
                </tr>
            @empty<tr><td colspan="6" class="text-center text-muted">Tidak ada user yang cocok.</td></tr>@endforelse
            </tbody>
        </table></div>
        {{ $users->links() }}
    </div>
</div>
@endsection
