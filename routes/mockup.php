<?php

use App\Http\Controllers\MockupController;
use Illuminate\Support\Facades\Route;

Route::middleware('web')->prefix('mockup')->name('mockup.')->group(function () {
    Route::get('/', [MockupController::class, 'index'])->name('index');

    Route::get('/home', fn () => app(MockupController::class)->routePlaceholder('Homepage'))->name('home');
    Route::get('/templates', fn () => app(MockupController::class)->routePlaceholder('Katalog Template'))->name('templates');
    Route::get('/templates/detail/{slug?}', fn (string $slug = 'minimalist-elegant') => app(MockupController::class)->routePlaceholder('Detail Template'))->name('template.detail');
    Route::get('/templates/preview/{slug?}', fn (string $slug = 'minimalist-elegant') => app(MockupController::class)->routePlaceholder('Preview Template'))->name('template.preview');
    Route::get('/pricing', fn () => app(MockupController::class)->routePlaceholder('Paket dan Harga'))->name('pricing');
    Route::get('/portfolio', fn () => app(MockupController::class)->routePlaceholder('Portofolio'))->name('portfolio');
    Route::get('/how-to', fn () => app(MockupController::class)->routePlaceholder('Cara Membuat Undangan'))->name('how-to');
    Route::get('/faq', fn () => app(MockupController::class)->routePlaceholder('FAQ'))->name('faq');
    Route::get('/contact', fn () => app(MockupController::class)->routePlaceholder('Kontak'))->name('contact');
    Route::get('/auth/login', fn () => app(MockupController::class)->routePlaceholder('Login'))->name('auth.login');
    Route::get('/auth/register', fn () => app(MockupController::class)->routePlaceholder('Registrasi'))->name('auth.register');
    Route::get('/auth/forgot', fn () => app(MockupController::class)->routePlaceholder('Lupa Password'))->name('auth.forgot');

    Route::get('/checkout', fn () => app(MockupController::class)->routePlaceholder('Checkout'))->name('checkout');
    Route::get('/payment/instruction', fn () => app(MockupController::class)->routePlaceholder('Instruksi Pembayaran'))->name('payment.instruction');
    Route::get('/payment/manual', fn () => app(MockupController::class)->routePlaceholder('Pembayaran Manual'))->name('payment.manual');
    Route::get('/payment/status', fn () => app(MockupController::class)->routePlaceholder('Status Pembayaran'))->name('payment.status');
    Route::get('/invoice', fn () => app(MockupController::class)->routePlaceholder('Invoice'))->name('invoice');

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
        Route::get('/user/'.$path, fn () => app(MockupController::class)->routePlaceholder($title))->name('user.'.$path);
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
        Route::get('/admin/'.$path, fn () => app(MockupController::class)->routePlaceholder($title))->name('admin.'.$path);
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
        Route::get('/accounting/'.$path, fn () => app(MockupController::class)->routePlaceholder($title))->name('accounting.'.$path);
    }

    $superRoutes = [
        'roles' => 'Role dan Permission',
        'admins' => 'Kelola Admin',
        'withdrawals' => 'Antrian Penarikan',
        'audit' => 'Audit Aktivitas',
        'security' => 'Pengaturan Keamanan',
    ];
    foreach ($superRoutes as $path => $title) {
        Route::get('/super/'.$path, fn () => app(MockupController::class)->routePlaceholder($title))->name('super.'.$path);
    }
});
