<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', "Super Admin - Elea's Invitation")</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.7.2/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/css/adminlte.min.css">
    <link rel="stylesheet" href="{{ asset('css/admin-mockup.css') }}">
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">
    <nav class="main-header navbar navbar-expand navbar-white navbar-light">
        <ul class="navbar-nav"><li class="nav-item"><span class="nav-link">Super Admin</span></li></ul>
        <ul class="navbar-nav ml-auto">
            <li class="nav-item"><a class="nav-link" href="{{ route('profile.edit') }}">{{ auth()->user()->name }}</a></li>
            <li class="nav-item"><form method="POST" action="{{ route('logout') }}" class="m-0">@csrf<button class="nav-link border-0 bg-transparent" type="submit">Keluar</button></form></li>
        </ul>
    </nav>
    <aside class="main-sidebar elevation-4 sidebar-dark-gold">
        <a href="{{ route('super.roles.index') }}" class="brand-link"><x-brand-logo /><span class="brand-text font-weight-light">Super Admin</span></a>
        <div class="sidebar"><nav class="mt-2"><ul class="nav nav-pills nav-sidebar flex-column">
            @can('security.manage')<li class="nav-item"><a href="{{ route('super.roles.index') }}" class="nav-link"><i class="nav-icon fas fa-user-shield"></i><p>Roles &amp; Permissions</p></a></li>@endcan
            @can('users.view')<li class="nav-item"><a href="{{ route('super.admins.index') }}" class="nav-link"><i class="nav-icon fas fa-users-cog"></i><p>Admins</p></a></li>@endcan
            @can('withdrawals.approve')<li class="nav-item"><a href="{{ route('super.withdrawals.index') }}" class="nav-link"><i class="nav-icon fas fa-wallet"></i><p>Withdrawals</p></a></li>@endcan
            @can('accounting.view')<li class="nav-item"><a href="{{ route('super.expenses.index') }}" class="nav-link"><i class="nav-icon fas fa-receipt"></i><p>Expense Approval</p></a></li>@endcan
            @can('audit.view')<li class="nav-item"><a href="{{ route('super.audit.index') }}" class="nav-link"><i class="nav-icon fas fa-clipboard-list"></i><p>Audit Activity</p></a></li>@endcan
            @can('security.manage')<li class="nav-item"><a href="{{ route('super.security.index') }}" class="nav-link"><i class="nav-icon fas fa-shield-alt"></i><p>Security</p></a></li>@endcan
        </ul></nav></div>
    </aside>
    <div class="content-wrapper">
        <section class="content-header"><div class="container-fluid"><h1>@yield('title')</h1></div></section>
        <section class="content"><div class="container-fluid">
            @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
            @if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
            @yield('content')
        </div></section>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/js/adminlte.min.js"></script>
@stack('scripts')
</body>
</html>
