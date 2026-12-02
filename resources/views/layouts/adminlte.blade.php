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
        <a href="{{ route('public.home') }}" class="brand-link"><x-brand-logo /><span class="brand-text font-weight-light">Admin</span></a>
        <div class="sidebar">
            <nav class="mt-2"><ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu">
                <li class="nav-header">DASHBOARD</li>
                @can('dashboard.view')<li class="nav-item"><a href="{{ route('admin.dashboard') }}" class="nav-link {{ request()->routeIs('admin.dashboard')?'active':'' }}"><i class="nav-icon fas fa-chart-pie"></i><p>Dashboard</p></a></li>@endcan
                @can('cms.manage')
                    <li class="nav-header">WEBSITE MANAGEMENT</li>
                    <li class="nav-item"><a href="{{ route('admin.cms.index', ['resource' => 'homepage']) }}" class="nav-link {{ request()->routeIs('admin.cms.index') && request()->query('resource') === 'homepage' ? 'active' : '' }}"><i class="nav-icon fas fa-house"></i><p>Landing Page</p></a></li>
                    <li class="nav-item"><a href="{{ route('admin.cms.index', ['resource' => 'banners']) }}" class="nav-link {{ request()->routeIs('admin.cms.index') && in_array(request()->query('resource', 'banners'), ['banners'], true) ? 'active' : '' }}"><i class="nav-icon fas fa-image"></i><p>Banner &amp; Hero</p></a></li>
                    <li class="nav-item"><a href="{{ route('admin.cms.index', ['resource' => 'faqs']) }}" class="nav-link {{ request()->routeIs('admin.cms.index') && request()->query('resource') === 'faqs' ? 'active' : '' }}"><i class="nav-icon fas fa-circle-question"></i><p>FAQ</p></a></li>
                    <li class="nav-item"><a href="{{ route('admin.cms.index', ['resource' => 'portfolios']) }}" class="nav-link {{ request()->routeIs('admin.cms.index') && request()->query('resource') === 'portfolios' ? 'active' : '' }}"><i class="nav-icon fas fa-images"></i><p>Portofolio</p></a></li>
                    <li class="nav-item"><a href="{{ route('admin.cms.index', ['resource' => 'testimonials']) }}" class="nav-link {{ request()->routeIs('admin.cms.index') && request()->query('resource') === 'testimonials' ? 'active' : '' }}"><i class="nav-icon fas fa-comment"></i><p>Testimoni</p></a></li>
                    <li class="nav-item"><a href="{{ route('admin.cms.index', ['resource' => 'pages']) }}" class="nav-link {{ request()->routeIs('admin.cms.index') && request()->query('resource') === 'pages' ? 'active' : '' }}"><i class="nav-icon fas fa-file-lines"></i><p>Halaman Informasi</p></a></li>
                    <li class="nav-item"><a href="{{ route('admin.settings.index') }}" class="nav-link {{ request()->routeIs('admin.settings.*') ? 'active' : '' }}"><i class="nav-icon fas fa-magnifying-glass"></i><p>SEO &amp; Metadata</p></a></li>
                @endcan
                @can('templates.manage')
                    <li class="nav-header">TEMPLATE MANAGEMENT</li>
                    <li class="nav-item"><a href="{{ route('admin.templates.index') }}" class="nav-link {{ request()->routeIs('admin.templates.*') && !request()->boolean('create') ? 'active' : '' }}"><i class="nav-icon fas fa-window-maximize"></i><p>Semua Template</p></a></li>
                    <li class="nav-item"><a href="{{ route('admin.templates.index', ['create' => 1]) }}" class="nav-link {{ request()->routeIs('admin.templates.*') && request()->boolean('create') ? 'active' : '' }}"><i class="nav-icon fas fa-plus"></i><p>Tambah Template</p></a></li>
                    <li class="nav-item"><a href="{{ route('admin.templates.index') }}#categoryForm" class="nav-link"><i class="nav-icon fas fa-tags"></i><p>Kategori Template</p></a></li>
                @endcan
                @can('music.manage')
                    <li class="nav-header">MUSIC MANAGEMENT</li>
                    <li class="nav-item"><a href="{{ route('admin.music.index') }}" class="nav-link {{ request()->routeIs('admin.music.*') && !request()->boolean('create') ? 'active' : '' }}"><i class="nav-icon fas fa-music"></i><p>Perpustakaan Musik</p></a></li>
                    <li class="nav-item"><a href="{{ route('admin.music.index', ['create' => 1]) }}" class="nav-link {{ request()->routeIs('admin.music.*') && request()->boolean('create') ? 'active' : '' }}"><i class="nav-icon fas fa-plus"></i><p>Tambah Musik</p></a></li>
                @endcan
                @can('users.view')
                    <li class="nav-header">USER MANAGEMENT</li>
                    <li class="nav-item"><a href="{{ route('admin.users.index') }}" class="nav-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}"><i class="nav-icon fas fa-users"></i><p>Pengguna</p></a></li>
                @endcan
                @if(auth()->user()->canAny(['packages.manage', 'vouchers.manage', 'orders.view', 'payments.verify']))
                    <li class="nav-header">COMMERCE</li>
                    @can('packages.manage')<li class="nav-item"><a href="{{ route('admin.packages.index') }}" class="nav-link {{ request()->routeIs('admin.packages.*') ? 'active' : '' }}"><i class="nav-icon fas fa-box"></i><p>Paket Berlangganan</p></a></li>@endcan
                    @can('vouchers.manage')<li class="nav-item"><a href="{{ route('admin.vouchers.index') }}" class="nav-link {{ request()->routeIs('admin.vouchers.*') ? 'active' : '' }}"><i class="nav-icon fas fa-ticket-alt"></i><p>Voucher</p></a></li>@endcan
                    @can('orders.view')<li class="nav-item"><a href="{{ route('admin.transactions.index') }}" class="nav-link {{ request()->routeIs('admin.transactions.*') && !request()->query('status') ? 'active' : '' }}"><i class="nav-icon fas fa-credit-card"></i><p>Transaksi</p></a></li>@endcan
                    @can('payments.verify')<li class="nav-item"><a href="{{ route('admin.transactions.index', ['status' => 'pending']) }}" class="nav-link {{ request()->routeIs('admin.transactions.*') && request()->query('status') === 'pending' ? 'active' : '' }}"><i class="nav-icon fas fa-circle-check"></i><p>Verifikasi Pembayaran</p></a></li>@endcan
                @endif
                @if(auth()->user()->canAny(['settings.manage', 'audit.view']))
                    <li class="nav-header">SYSTEM</li>
                    @can('settings.manage')<li class="nav-item"><a href="{{ route('admin.settings.index') }}" class="nav-link {{ request()->routeIs('admin.settings.*') ? 'active' : '' }}"><i class="nav-icon fas fa-cog"></i><p>Pengaturan Website</p></a></li>@endcan
                    @can('audit.view')<li class="nav-item"><a href="{{ route('admin.audit.index') }}" class="nav-link {{ request()->routeIs('admin.audit.*') ? 'active' : '' }}"><i class="nav-icon fas fa-clipboard-list"></i><p>Audit Aktivitas</p></a></li>@endcan
                @endif
            </ul></nav>
        </div>
    </aside>
    @php
        $breadcrumbSection = match (true) {
            request()->routeIs('admin.cms.*') => 'Website Management',
            request()->routeIs('admin.templates.*') => 'Template Management',
            request()->routeIs('admin.music.*') => 'Music Management',
            request()->routeIs('admin.packages.*', 'admin.vouchers.*', 'admin.transactions.*', 'admin.payments.*') => 'Commerce',
            request()->routeIs('admin.settings.*', 'admin.audit.*') => 'System',
            request()->routeIs('admin.users.*') => 'User Management',
            default => null,
        };
    @endphp
    <div class="content-wrapper"><section class="content-header"><div class="container-fluid"><div class="row mb-2"><div class="col-sm-6"><h1>@yield('title')</h1></div><div class="col-sm-6"><ol class="breadcrumb float-sm-right"><li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>@if($breadcrumbSection)<li class="breadcrumb-item">{{ $breadcrumbSection }}</li>@endif<li class="breadcrumb-item active">@yield('title')</li></ol></div></div></div></section><section class="content"><div class="container-fluid">@yield('content')</div></section></div>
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
