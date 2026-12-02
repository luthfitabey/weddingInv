<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', "Accounting - Elea's Invitation")</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.7.2/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/css/adminlte.min.css">
    <link rel="stylesheet" href="{{ asset('css/accounting-mockup.css') }}">
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">
    <nav class="main-header navbar navbar-expand navbar-white navbar-light">
        <ul class="navbar-nav"><li class="nav-item"><a class="nav-link" data-widget="pushmenu" href="#"><i class="fas fa-bars"></i></a></li></ul>
        <ul class="navbar-nav ml-auto">
            <li class="nav-item"><a class="nav-link" href="#"><i class="far fa-bell"></i></a></li>
            <li class="nav-item"><span class="accounting-avatar">AK</span></li>
            <li class="nav-item">
                <form method="POST" action="{{ route('logout') }}" class="m-0">
                    @csrf
                    <button class="nav-link border-0 bg-transparent" type="submit"><i class="fas fa-sign-out-alt mr-1" aria-hidden="true"></i>Keluar</button>
                </form>
            </li>
        </ul>
    </nav>
    <aside class="main-sidebar elevation-4 accounting-sidebar"><a href="{{ route('public.home') }}" class="brand-link"><x-brand-logo /><span class="brand-text">Accounting</span></a><div class="sidebar"><nav class="mt-3"><ul class="nav nav-pills nav-sidebar flex-column"><li class="nav-item"><a class="nav-link {{ request()->routeIs('accounting.dashboard')?'active':'' }}" href="{{ route('accounting.dashboard') }}"><i class="nav-icon fas fa-chart-pie"></i><p>Dashboard</p></a></li><li class="nav-item"><a class="nav-link" href="{{ route('accounting.revenue.index') }}"><i class="nav-icon fas fa-arrow-down"></i><p>Pendapatan</p></a></li><li class="nav-item"><a class="nav-link" href="{{ route('accounting.expenses.index') }}"><i class="nav-icon fas fa-arrow-up"></i><p>Pengeluaran</p></a></li><li class="nav-item"><a class="nav-link" href="{{ route('accounting.reconciliation') }}"><i class="nav-icon fas fa-check-double"></i><p>Rekonsiliasi</p></a></li><li class="nav-item"><a class="nav-link" href="{{ route('accounting.withdrawals.index') }}"><i class="nav-icon fas fa-wallet"></i><p>Penarikan Dana</p></a></li><li class="nav-item"><a class="nav-link" href="{{ route('accounting.ledger.index') }}"><i class="nav-icon fas fa-book"></i><p>Ledger</p></a></li><li class="nav-item"><a class="nav-link" href="{{ route('accounting.reports.index') }}"><i class="nav-icon fas fa-file-alt"></i><p>Laporan</p></a></li></ul></nav></div></aside>
    <div class="content-wrapper"><section class="content-header"><div class="container-fluid"><h1>@yield('title')</h1></div></section><section class="content"><div class="container-fluid">@yield('content')</div></section></div>
</div>
<script src="https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js"></script><script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script><script src="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/js/adminlte.min.js"></script><script src="https://cdn.jsdelivr.net/npm/chart.js@4.5.1/dist/chart.umd.min.js"></script>
@stack('scripts')
</body>
</html>
