<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\MockupController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\UserInvitationController;
use App\Models\Invitation;
use App\Support\MockupData;
use Illuminate\Support\Facades\Route;

Route::middleware('web')->prefix('mockup')->name('mockup.')->group(function () {
    Route::get('/home', fn () => view('mockup.public.home', ['stats' => MockupData::stats(), 'templates' => MockupData::templates()]))->name('home');
    Route::get('/templates', fn () => view('mockup.public.catalog', ['templates' => MockupData::templates()]))->name('templates');
    Route::get('/templates/detail/{slug?}', fn (string $slug = 'minimalist-elegant') => view('mockup.public.template-detail', ['slug' => $slug, 'templates' => MockupData::templates()]))->name('template.detail');
    Route::get('/templates/preview/{slug?}', fn (string $slug = 'minimalist-elegant') => view('mockup.public.template-preview', ['slug' => $slug, 'invitation' => MockupData::invitation()]))->name('template.preview');
    Route::get('/pricing', fn () => view('mockup.public.pricing'))->name('pricing');
    Route::get('/portfolio', fn () => view('mockup.public.portfolio'))->name('portfolio');
    Route::get('/how-to', fn () => view('mockup.public.how-to'))->name('how-to');
    Route::get('/faq', fn () => view('mockup.public.faq'))->name('faq');
    Route::get('/contact', fn () => view('mockup.public.contact'))->name('contact');
    Route::get('/auth/login', [AuthController::class, 'showLogin'])->middleware('guest')->name('auth.login');
    Route::get('/auth/register', [AuthController::class, 'showRegister'])->middleware('guest')->name('auth.register');
    Route::get('/auth/forgot', [AuthController::class, 'showForgotPassword'])->middleware('guest')->name('auth.forgot');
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
        $role = $path === 'profile' ? ['auth', 'active'] : ['auth', 'active', 'verified', 'role:user'];
        $action = match ($path) {
            'profile' => [ProfileController::class, 'edit'],
            'invitations' => [UserInvitationController::class, 'index'],
            'guests', 'rsvp', 'wishes' => function () use ($path) {
                $invitation = Invitation::query()->where('user_id', auth()->id())->latest()->first();
                if (! $invitation) {
                    return redirect()->route('invitation.index');
                }

                $route = [
                    'guests' => 'invitation.guests.index',
                    'rsvp' => 'invitation.rsvps.index',
                    'wishes' => 'invitation.wishes.index',
                ][$path];

                return redirect()->route($route, $invitation);
            },
            default => fn () => view('mockup.user.'.$path),
        };
        Route::get('/user/'.$path, $action)->middleware($role)->name('user.'.$path);
    }

    $adminRedirects = [
        'dashboard' => ['admin.dashboard', 'dashboard.view'],
        'users' => ['admin.users.index', 'users.view'],
        'templates' => ['admin.templates.index', 'templates.manage'],
        'categories' => ['admin.templates.index', 'templates.manage'],
        'packages' => ['admin.packages.index', 'packages.manage'],
        'vouchers' => ['admin.vouchers.index', 'vouchers.manage'],
        'transactions' => ['admin.transactions.index', 'orders.view'],
        'cms' => ['admin.cms.index', 'cms.manage'],
        'settings' => ['admin.settings.index', 'settings.manage'],
    ];
    foreach ($adminRedirects as $path => [$destination, $permission]) {
        Route::get('/admin/'.$path, fn () => redirect()->route($destination))
            ->middleware(['auth', 'active', 'verified', 'role:admin|super-admin', 'permission:'.$permission])
            ->name('admin.'.$path);
    }

    $accountingRoutes = [
        'dashboard' => 'accounting.dashboard',
        'revenue' => 'accounting.revenue.index',
        'expenses' => 'accounting.expenses.index',
        'reconciliation' => 'accounting.reconciliation',
        'withdrawals' => 'accounting.withdrawals.index',
        'ledger' => 'accounting.ledger.index',
        'reports' => 'accounting.reports.index',
    ];
    foreach ($accountingRoutes as $path => $destination) {
        Route::get('/accounting/'.$path, fn () => redirect()->route($destination))
            ->middleware(['auth', 'active', 'verified', 'role:accounting|super-admin', 'permission:accounting.view'])
            ->name('accounting.'.$path);
    }

    $superRoutes = [
        'roles' => 'super.roles.index',
        'admins' => 'super.admins.index',
        'withdrawals' => 'super.withdrawals.index',
        'audit' => 'super.audit.index',
        'security' => 'super.security.index',
    ];
    foreach ($superRoutes as $path => $destination) {
        Route::get('/super/'.$path, fn () => redirect()->route($destination))
            ->middleware(['auth', 'active', 'verified', 'role:super-admin'])->name('super.'.$path);
    }
});
