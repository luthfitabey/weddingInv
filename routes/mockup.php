<?php

use App\Http\Controllers\MockupController;
use App\Support\MockupData;
use Illuminate\Support\Facades\Route;

Route::middleware('web')->prefix('mockup')->name('mockup.')->group(function () {
    Route::get('/', [MockupController::class, 'index'])->name('index');

    Route::get('/home', fn () => view('mockup.public.home', ['stats' => MockupData::stats(), 'templates' => MockupData::templates()]))->name('home');
    Route::get('/templates', fn () => view('mockup.public.catalog', ['templates' => MockupData::templates()]))->name('templates');
    Route::get('/templates/detail/{slug?}', fn (string $slug = 'minimalist-elegant') => view('mockup.public.template-detail', ['slug' => $slug, 'templates' => MockupData::templates()]))->name('template.detail');
    Route::get('/templates/preview/{slug?}', fn (string $slug = 'minimalist-elegant') => view('mockup.public.template-preview', ['slug' => $slug, 'invitation' => MockupData::invitation()]))->name('template.preview');
    Route::get('/pricing', fn () => view('mockup.public.pricing'))->name('pricing');
    Route::get('/portfolio', fn () => view('mockup.public.portfolio'))->name('portfolio');
    Route::get('/how-to', fn () => view('mockup.public.how-to'))->name('how-to');
    Route::get('/faq', fn () => view('mockup.public.faq'))->name('faq');
    Route::get('/contact', fn () => view('mockup.public.contact'))->name('contact');
    Route::get('/auth/login', fn () => view('mockup.public.auth-login'))->name('auth.login');
    Route::get('/auth/register', fn () => view('mockup.public.auth-register'))->name('auth.register');
    Route::get('/auth/forgot', fn () => view('mockup.public.auth-forgot'))->name('auth.forgot');
    Route::get('/terms', fn () => view('mockup.public.terms'))->name('terms');
    Route::get('/privacy', fn () => view('mockup.public.privacy'))->name('privacy');
    Route::get('/error/404', fn () => view('mockup.public.error-404'))->name('error.404');
    Route::get('/error/500', fn () => view('mockup.public.error-500'))->name('error.500');

    Route::get('/checkout', fn () => view('mockup.purchase.checkout'))->name('checkout');
    Route::get('/payment/instruction', fn () => view('mockup.purchase.instruction'))->name('payment.instruction');
    Route::get('/payment/manual', fn () => view('mockup.purchase.manual'))->name('payment.manual');
    Route::get('/payment/status', fn () => view('mockup.purchase.status'))->name('payment.status');
    Route::get('/invoice', fn () => view('mockup.purchase.invoice'))->name('invoice');

    Route::get('/invitation/{template}', [MockupController::class, 'invitation'])->name('invitation');

    $userRoutes = [
        'dashboard' => 'Dashboard User',
        'templates' => 'Template Saya',
        'invitations' => 'Undangan Saya',
        'editor' => 'Editor Undangan',
        'guests' => 'Daftar Tamu',
        'rsvp' => 'RSVP',
        'wishes' => 'Ucapan',
        'payments' => 'Pembayaran',
        'profile' => 'Profil dan Keamanan',
    ];
    foreach ($userRoutes as $path => $title) {
        Route::get('/user/'.$path, fn () => view('mockup.user.'.$path))->name('user.'.$path);
    }

    $adminRoutes = [
        'dashboard' => 'Dashboard Admin',
        'users' => 'User Admin',
        'templates' => 'Template Admin',
        'categories' => 'Kategori Template',
        'packages' => 'Paket',
        'vouchers' => 'Voucher',
        'transactions' => 'Transaksi dan Pembayaran',
        'cms' => 'CMS',
        'settings' => 'Pengaturan dan Log',
    ];
    foreach ($adminRoutes as $path => $title) {
        Route::get('/admin/'.$path, fn () => view('mockup.admin.page', ['section' => $path, 'title' => $title]))->name('admin.'.$path);
    }

    $accountingRoutes = [
        'dashboard' => 'Dashboard Keuangan',
        'revenue' => 'Pendapatan',
        'expenses' => 'Pengeluaran',
        'reconciliation' => 'Rekonsiliasi',
        'withdrawals' => 'Penarikan Dana',
        'ledger' => 'Ledger',
        'reports' => 'Laporan',
    ];
    foreach ($accountingRoutes as $path => $title) {
        Route::get('/accounting/'.$path, fn () => view('mockup.accounting.page', ['section' => $path, 'title' => $title]))->name('accounting.'.$path);
    }

    $superRoutes = [
        'roles' => 'Role dan Permission',
        'admins' => 'Kelola Admin',
        'withdrawals' => 'Antrian Penarikan',
        'audit' => 'Audit Aktivitas',
        'security' => 'Pengaturan Keamanan',
    ];
    foreach ($superRoutes as $path => $title) {
        Route::get('/super/'.$path, fn () => view('mockup.super.page', ['section' => $path, 'title' => $title]))->name('super.'.$path);
    }
});
