<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', "Admin - Elea's Invitation")</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.7.2/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/css/adminlte.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/datatables.net-bs4@2.3.4/css/dataTables.bootstrap4.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11.26.3/dist/sweetalert2.min.css">
    <link rel="stylesheet" href="{{ asset('css/admin-mockup.css') }}">
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">
    <nav class="main-header navbar navbar-expand navbar-white navbar-light">
        <ul class="navbar-nav"><li class="nav-item"><a class="nav-link" data-widget="pushmenu" href="#" role="button"><i class="fas fa-bars"></i></a></li></ul>
        <ul class="navbar-nav ml-auto">
            <li class="nav-item"><a class="nav-link" href="{{ route('profile.edit') }}">{{ auth()->user()->name }}</a></li>
            <li class="nav-item"><form method="POST" action="{{ route('logout') }}" class="m-0">@csrf<button class="nav-link border-0 bg-transparent" type="submit">Keluar</button></form></li>
        </ul>
    </nav>
    <aside class="main-sidebar elevation-4 sidebar-dark-gold">
        <a href="{{ route('admin.dashboard') }}" class="brand-link"><x-brand-logo /><span class="brand-text font-weight-light">Admin</span></a>
        <div class="sidebar">
            <nav class="mt-2"><ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu">
                @can('dashboard.view')<li class="nav-item"><a href="{{ route('admin.dashboard') }}" class="nav-link {{ request()->routeIs('admin.dashboard')?'active':'' }}"><i class="nav-icon fas fa-chart-pie"></i><p>Dashboard</p></a></li>@endcan
                @can('users.view')<li class="nav-item"><a href="{{ route('admin.users.index') }}" class="nav-link {{ request()->routeIs('admin.users.*')?'active':'' }}"><i class="nav-icon fas fa-users"></i><p>User</p></a></li>@endcan
                @can('templates.manage')<li class="nav-item"><a href="{{ route('admin.templates.index') }}" class="nav-link {{ request()->routeIs('admin.templates.*')?'active':'' }}"><i class="nav-icon fas fa-window-maximize"></i><p>Template &amp; Kategori</p></a></li>@endcan
                @can('packages.manage')<li class="nav-item"><a href="{{ route('admin.packages.index') }}" class="nav-link {{ request()->routeIs('admin.packages.*')?'active':'' }}"><i class="nav-icon fas fa-box"></i><p>Paket</p></a></li>@endcan
                @can('vouchers.manage')<li class="nav-item"><a href="{{ route('admin.vouchers.index') }}" class="nav-link {{ request()->routeIs('admin.vouchers.*')?'active':'' }}"><i class="nav-icon fas fa-ticket-alt"></i><p>Voucher</p></a></li>@endcan
                @can('orders.view')<li class="nav-item"><a href="{{ route('admin.transactions.index') }}" class="nav-link {{ request()->routeIs('admin.transactions.*')?'active':'' }}"><i class="nav-icon fas fa-credit-card"></i><p>Transaksi</p></a></li>@endcan
                @can('cms.manage')<li class="nav-item"><a href="{{ route('admin.cms.index') }}" class="nav-link {{ request()->routeIs('admin.cms.*')?'active':'' }}"><i class="nav-icon fas fa-layer-group"></i><p>CMS</p></a></li>@endcan
                @can('settings.manage')<li class="nav-item"><a href="{{ route('admin.settings.index') }}" class="nav-link {{ request()->routeIs('admin.settings.*')?'active':'' }}"><i class="nav-icon fas fa-cog"></i><p>Pengaturan</p></a></li>@endcan
                @can('audit.view')<li class="nav-item"><a href="{{ route('admin.audit.index') }}" class="nav-link {{ request()->routeIs('admin.audit.*')?'active':'' }}"><i class="nav-icon fas fa-clipboard-list"></i><p>Audit Log</p></a></li>@endcan
            </ul></nav>
        </div>
    </aside>
    <div class="content-wrapper"><section class="content-header"><div class="container-fluid"><div class="row mb-2"><div class="col-sm-6"><h1>@yield('title')</h1></div><div class="col-sm-6"><ol class="breadcrumb float-sm-right"><li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Admin</a></li><li class="breadcrumb-item active">@yield('title')</li></ol></div></div></div></section><section class="content"><div class="container-fluid">@yield('content')</div></section></div>
</div>
<script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/js/adminlte.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/datatables.net@2.3.4/js/dataTables.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/datatables.net-bs4@2.3.4/js/dataTables.bootstrap4.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.5.1/dist/chart.umd.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.26.3/dist/sweetalert2.all.min.js"></script>
<script>
$(function(){
 $('[data-table]').DataTable({pageLength:5,lengthChange:false,language:{search:'Cari:',paginate:{next:'›',previous:'‹'}}});
});
</script>
@stack('scripts')
</body>
</html>
