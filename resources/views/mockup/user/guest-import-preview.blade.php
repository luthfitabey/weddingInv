@extends('layouts.user-dashboard')
@section('title', 'Pratinjau Import Tamu')
@section('content')
<div class="dashboard-page-header"><div><p>{{ $invitation->title }}</p><h1>Pratinjau Import Tamu</h1></div></div>
<div class="dashboard-card">
    <p><strong>{{ count($valid) }}</strong> baris siap diimpor; <strong>{{ count($failed) }}</strong> baris gagal atau duplikat.</p>
    @if($valid)
        <h2 class="h5">Contoh data valid</h2>
        <div class="responsive-table"><table><thead><tr><th>Nama</th><th>WhatsApp</th><th>Email</th><th>Kategori</th><th>Grup</th></tr></thead><tbody>
            @foreach(array_slice($valid, 0, 10) as $row)<tr><td>{{ $row['name'] }}</td><td>{{ $row['whatsapp'] }}</td><td>{{ $row['email'] }}</td><td>{{ $row['category'] }}</td><td>{{ $row['group_name'] }}</td></tr>@endforeach
        </tbody></table></div>
    @endif
    @if($failed)
        <h2 class="h5 mt-4">Baris yang perlu diperbaiki</h2>
        <ul>@foreach(array_slice($failed, 0, 50) as $item)<li>Baris {{ $item['row'] }}: {{ implode(' ', $item['errors']) }}</li>@endforeach</ul>
    @endif
    <div class="d-flex gap-2 mt-3">
        @if($valid)
            <form method="POST" action="{{ route('invitation.guests.import', [$invitation, $batch]) }}">@csrf<button class="btn btn-dashboard" type="submit">Impor {{ count($valid) }} Tamu Valid</button></form>
        @endif
        <a class="btn btn-dashboard-outline" href="{{ route('invitation.guests.index', $invitation) }}">Batal</a>
    </div>
</div>
@endsection
