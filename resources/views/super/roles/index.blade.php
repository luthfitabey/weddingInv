@extends('layouts.superadmin')
@section('title', 'Role & Permission')
@section('content')
<div class="card"><div class="card-header"><h3 class="card-title">Buat role khusus</h3></div><div class="card-body">
<form method="POST" action="{{ route('super.roles.store') }}">@csrf<div class="form-group"><label>Nama role (huruf kecil dan tanda hubung)</label><input class="form-control" name="name" required pattern="[a-z][a-z0-9-]*" maxlength="80"></div><div class="form-row">@foreach($permissions as $permission)<label class="col-md-3"><input type="checkbox" name="permissions[]" value="{{ $permission->name }}"> {{ $permission->name }}</label>@endforeach</div><button class="btn btn-primary mt-3">Tambah role</button></form>
</div></div>
@foreach($roles as $role)
<div class="card"><div class="card-header"><h3 class="card-title">{{ $role->name }} <small>({{ $role->users_count }} pengguna)</small></h3>@if($role->name === $protectedRole)<span class="badge badge-warning float-right">Dilindungi — permission tidak dapat diubah</span>@endif</div><div class="card-body">
@if($role->name !== $protectedRole)
<form method="POST" action="{{ route('super.roles.permissions', $role) }}">@csrf @method('PUT')
<div class="form-row mb-3">@foreach($permissions as $permission)<label class="col-md-3 mb-2"><input type="checkbox" name="permissions[]" value="{{ $permission->name }}" @checked($role->hasPermissionTo($permission))> {{ $permission->name }}</label>@endforeach</div><button class="btn btn-sm btn-primary">Simpan permission</button>
</form>
@else
<div class="text-muted">@foreach($role->permissions as $permission)<span class="badge badge-secondary mr-1">{{ $permission->name }}</span>@endforeach</div>
@endif
@if(! in_array($role->name, ['super-admin','admin','accounting','user'], true))
<form method="POST" action="{{ route('super.roles.rename', $role) }}" class="form-inline mt-3">@csrf @method('PUT')<label class="mr-2">Nama</label><input class="form-control form-control-sm mr-2" name="name" required value="{{ $role->name }}"><button class="btn btn-sm btn-outline-primary">Ubah nama</button></form>
@if($role->users_count === 0)<form method="POST" action="{{ route('super.roles.destroy', $role) }}" class="mt-2">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" onclick="return confirm('Hapus role yang tidak digunakan?')">Hapus role</button></form>@endif
@endif
</div></div>
@endforeach
<div class="card"><div class="card-header"><h3 class="card-title">Assign role kepada pengguna</h3></div><div class="card-body table-responsive">
<table class="table table-sm"><thead><tr><th>Pengguna</th><th>Role saat ini</th><th>Ubah role</th></tr></thead><tbody>
@forelse($users as $user)<tr><td>{{ $user->name }}<br><small>{{ $user->email }}</small></td><td>{{ $user->getRoleNames()->implode(', ') ?: 'Belum ada role' }}</td><td><form method="POST" action="{{ route('super.roles.assign-user', $user) }}">@csrf @method('PATCH')<div class="input-group"><select class="form-control" name="role">@foreach($assignableRoles as $role)<option value="{{ $role->name }}" @selected($user->hasRole($role->name))>{{ $role->name }}</option>@endforeach</select><div class="input-group-append"><button class="btn btn-sm btn-outline-primary">Simpan</button></div></div></form></td></tr>
@empty<tr><td colspan="3">Tidak ada pengguna.</td></tr>@endforelse
</tbody></table>{{ $users->links() }}</div></div>
@endsection
