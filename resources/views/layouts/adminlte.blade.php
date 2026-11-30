<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title','Admin - Elora')</title>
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
        <ul class="navbar-nav ml-auto"><li class="nav-item"><a class="nav-link" href="#"><i class="far fa-bell"></i></a></li><li class="nav-item"><a class="nav-link" href="#"><span class="admin-avatar">SA</span></a></li></ul>
    </nav>
    <aside class="main-sidebar elevation-4 sidebar-dark-gold">
        <a href="{{ route('mockup.admin.dashboard') }}" class="brand-link"><x-brand-logo /><span class="brand-text font-weight-light">Admin</span></a>
        <div class="sidebar">
            <nav class="mt-2"><ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu">
                <li class="nav-item"><a href="{{ route('mockup.admin.dashboard') }}" class="nav-link {{ request()->routeIs('mockup.admin.dashboard')?'active':'' }}"><i class="nav-icon fas fa-chart-pie"></i><p>Dashboard</p></a></li>
                <li class="nav-item"><a href="{{ route('mockup.admin.users') }}" class="nav-link {{ request()->routeIs('mockup.admin.users')?'active':'' }}"><i class="nav-icon fas fa-users"></i><p>User</p></a></li>
                <li class="nav-item"><a href="{{ route('mockup.admin.templates') }}" class="nav-link {{ request()->routeIs('mockup.admin.templates')?'active':'' }}"><i class="nav-icon fas fa-window-maximize"></i><p>Template</p></a></li>
                <li class="nav-item"><a href="{{ route('mockup.admin.categories') }}" class="nav-link"><i class="nav-icon fas fa-tags"></i><p>Kategori</p></a></li>
                <li class="nav-item"><a href="{{ route('mockup.admin.packages') }}" class="nav-link"><i class="nav-icon fas fa-box"></i><p>Paket</p></a></li>
                <li class="nav-item"><a href="{{ route('mockup.admin.vouchers') }}" class="nav-link"><i class="nav-icon fas fa-ticket-alt"></i><p>Voucher</p></a></li>
                <li class="nav-item"><a href="{{ route('mockup.admin.transactions') }}" class="nav-link"><i class="nav-icon fas fa-credit-card"></i><p>Transaksi</p></a></li>
                <li class="nav-item"><a href="{{ route('mockup.admin.cms') }}" class="nav-link"><i class="nav-icon fas fa-layer-group"></i><p>CMS</p></a></li>
                <li class="nav-item"><a href="{{ route('mockup.admin.settings') }}" class="nav-link"><i class="nav-icon fas fa-cog"></i><p>Pengaturan &amp; Log</p></a></li>
            </ul></nav>
        </div>
    </aside>
    <div class="content-wrapper"><section class="content-header"><div class="container-fluid"><div class="row mb-2"><div class="col-sm-6"><h1>@yield('title')</h1></div><div class="col-sm-6"><ol class="breadcrumb float-sm-right"><li class="breadcrumb-item"><a href="{{ route('mockup.admin.dashboard') }}">Admin</a></li><li class="breadcrumb-item active">@yield('title')</li></ol></div></div></div></section><section class="content"><div class="container-fluid">@yield('content')</div></section></div>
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
 $('[data-swal]').on('click',function(e){e.preventDefault();Swal.fire({title:'Konfirmasi aksi?',text:'Aksi ini belum terhubung pada backend.',icon:'question',showCancelButton:true,confirmButtonText:'Ya',cancelButtonText:'Batal',confirmButtonColor:'#b08d57'});});
});
</script>
@stack('scripts')
</body>
</html>
