<?php

use App\Http\Controllers\AccountingController;
use App\Http\Controllers\AdminCmsController;
use App\Http\Controllers\AdminCommerceController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AdminMusicController;
use App\Http\Controllers\AdminTemplateController;
use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\InvitationEngagementController;
use App\Http\Controllers\InvitationGuestController;
use App\Http\Controllers\InvitationSettingsController;
use App\Http\Controllers\MidtransWebhookController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\PublicInvitationController;
use App\Http\Controllers\SuperAdminController;
use App\Http\Controllers\TemplatePreviewController;
use App\Http\Controllers\UserInvitationController;
use App\Models\Page;
use App\Models\Template;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicController::class, 'home'])->name('public.home');

Route::get('/home', [PublicController::class, 'home'])->name('public.home.alias');
Route::get('/templates', [PublicController::class, 'catalog'])->name('public.templates');
Route::get('/templates/{slug}/preview', [PublicController::class, 'templatePreview'])->name('public.template.dynamic-preview');
Route::get('/preview/template/{slug}', [TemplatePreviewController::class, 'publicPreview'])
    ->whereIn('slug', array_keys(config('invitation_templates', [])))
    ->name('public.template.preview');
Route::get('/templates/{slug}', [PublicController::class, 'template'])->name('public.template');
Route::get('/pricing', [PublicController::class, 'pricing'])->name('public.pricing');
Route::get('/portfolio', [PublicController::class, 'portfolio'])->name('public.portfolio');
Route::get('/faq', [PublicController::class, 'faq'])->name('public.faq');
Route::get('/how-to', fn () => view('mockup.public.how-to'))->name('public.how-to');
Route::get('/pages/{slug}', [PublicController::class, 'page'])->where('slug', '^(?!terms$|privacy$)[a-z0-9-]+$')->name('public.page');
Route::get('/contact', [ContactController::class, 'create'])->name('public.contact');
Route::post('/contact', [ContactController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('public.contact.store');
Route::get('/terms', fn () => app(PublicController::class)->page('terms'))->name('public.terms');
Route::get('/privacy', fn () => app(PublicController::class)->page('privacy'))->name('public.privacy');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.store');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1')->name('register.store');
    Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:10,1')->name('password.store');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');
Route::get('/email/verify', [AuthController::class, 'verificationNotice'])
    ->middleware('auth')->name('verification.notice');
Route::get('/email/verify/{id}/{hash}', function (EmailVerificationRequest $request) {
    $request->fulfill();

    return redirect()->intended(route('dashboard'))->with('status', 'Email berhasil diverifikasi.');
})->middleware(['auth', 'signed', 'throttle:6,1'])->name('verification.verify');
Route::post('/email/verification-notification', [AuthController::class, 'resendVerification'])
    ->middleware(['auth', 'throttle:6,1'])->name('verification.send');

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/dashboard', [AuthController::class, 'dashboard'])->name('dashboard');
    Route::get('/dashboard/super-admin', fn () => redirect()->route('super.roles.index'))
        ->middleware(['verified', 'role:super-admin', 'permission:security.manage'])->name('dashboard.super-admin');
    Route::get('/dashboard/admin', fn () => redirect()->route('admin.dashboard'))
        ->middleware('role:admin|super-admin')->name('dashboard.admin');
    Route::get('/dashboard/accounting', fn () => redirect()->route('accounting.dashboard'))
        ->middleware(['verified', 'role:accounting|super-admin', 'permission:accounting.view'])->name('dashboard.accounting');
    Route::get('/dashboard/user', [AuthController::class, 'userDashboard'])
        ->middleware('role:user')->name('dashboard.user');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/photo', [ProfileController::class, 'updatePhoto'])->name('profile.photo');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
});

Route::get('/robots.txt', fn () => response("# Elea's Invitation\nUser-agent: *\nAllow: /\nSitemap: ".url('/sitemap.xml')."\n", 200, ['Content-Type' => 'text/plain']));

Route::post('/webhooks/midtrans', MidtransWebhookController::class)->name('webhooks.midtrans');

Route::middleware(['auth', 'active', 'verified'])->group(function () {
    Route::get('/checkout/{slug}', [CheckoutController::class, 'create'])->name('purchase.checkout');
    Route::get('/checkout/package/{slug}', [CheckoutController::class, 'createPackage'])->name('purchase.package.checkout');
    Route::post('/checkout', [CheckoutController::class, 'store'])->name('purchase.store');
    Route::get('/payments', [CheckoutController::class, 'payments'])->name('purchase.payments');
    Route::get('/orders/{order}/instruction', [CheckoutController::class, 'instruction'])->name('purchase.instruction');
    Route::post('/orders/{order}/midtrans', [CheckoutController::class, 'retryMidtrans'])->name('purchase.midtrans.retry');
    Route::get('/orders/{order}/manual', [CheckoutController::class, 'manual'])->name('purchase.manual');
    Route::post('/orders/{order}/manual', [CheckoutController::class, 'uploadManual'])->name('purchase.manual.upload');
    Route::get('/orders/{order}/status', [CheckoutController::class, 'status'])->name('purchase.status');
    Route::get('/orders/{order}/invoice', [CheckoutController::class, 'invoice'])->name('purchase.invoice');
});

Route::middleware(['auth', 'active', 'verified'])->group(function () {
    Route::get('/dashboard/invitations', [UserInvitationController::class, 'index'])->name('invitation.index');
    Route::post('/dashboard/invitations', [UserInvitationController::class, 'create'])->name('invitation.create');
    Route::get('/dashboard/invitations/{invitation}/editor', [UserInvitationController::class, 'editor'])->name('invitation.editor');
    Route::get('/dashboard/invitations/{invitation}/preview', [PublicInvitationController::class, 'preview'])->name('invitation.preview');
    Route::post('/dashboard/invitations/{invitation}/media', [UserInvitationController::class, 'uploadMedia'])->name('invitation.media.upload');
    Route::put('/dashboard/invitations/{invitation}/tabs/{tab}', [UserInvitationController::class, 'saveTab'])->name('invitation.tab.save');
    Route::post('/dashboard/invitations/{invitation}/publish', [UserInvitationController::class, 'publish'])->name('invitation.publish');
    Route::post('/dashboard/invitations/{invitation}/unpublish', [UserInvitationController::class, 'unpublish'])->name('invitation.unpublish');
    Route::delete('/dashboard/invitations/{invitation}', [UserInvitationController::class, 'destroy'])->name('invitation.destroy');

    Route::get('/dashboard/invitations/{invitation}/guests', [InvitationGuestController::class, 'index'])->name('invitation.guests.index');
    Route::get('/dashboard/invitations/{invitation}/guests/create', [InvitationGuestController::class, 'create'])->name('invitation.guests.create');
    Route::post('/dashboard/invitations/{invitation}/guests', [InvitationGuestController::class, 'store'])->name('invitation.guests.store');
    Route::get('/dashboard/invitations/{invitation}/guests/template', [InvitationGuestController::class, 'downloadTemplate'])->name('invitation.guests.template');
    Route::post('/dashboard/invitations/{invitation}/guests/import/preview', [InvitationGuestController::class, 'importPreview'])->name('invitation.guests.import.preview');
    Route::post('/dashboard/invitations/{invitation}/guests/import/{batch}', [InvitationGuestController::class, 'import'])->name('invitation.guests.import');
    Route::get('/dashboard/invitations/{invitation}/guests/export', [InvitationGuestController::class, 'export'])->name('invitation.guests.export');
    Route::post('/dashboard/invitations/{invitation}/guests/bulk-delete', [InvitationGuestController::class, 'bulkDelete'])->name('invitation.guests.bulk-delete');
    Route::patch('/dashboard/invitations/{invitation}/guests/bulk-update', [InvitationGuestController::class, 'bulkUpdate'])->name('invitation.guests.bulk-update');
    Route::post('/dashboard/invitations/{invitation}/guests/{guest}/regenerate-token', [InvitationGuestController::class, 'regenerateToken'])->name('invitation.guests.regenerate-token');
    Route::get('/dashboard/invitations/{invitation}/guests/{guest}/qr', [InvitationGuestController::class, 'qr'])->name('invitation.guests.qr');
    Route::get('/dashboard/invitations/{invitation}/guests/{guest}/qr/download', [InvitationGuestController::class, 'downloadQr'])->name('invitation.guests.qr.download');
    Route::get('/dashboard/invitations/{invitation}/guests/{guest}/edit', [InvitationGuestController::class, 'edit'])->name('invitation.guests.edit');
    Route::put('/dashboard/invitations/{invitation}/guests/{guest}', [InvitationGuestController::class, 'update'])->name('invitation.guests.update');
    Route::delete('/dashboard/invitations/{invitation}/guests/{guest}', [InvitationGuestController::class, 'destroy'])->name('invitation.guests.destroy');
    Route::post('/dashboard/invitations/{invitation}/check-in', [InvitationGuestController::class, 'checkIn'])->name('invitation.guests.check-in');

    Route::get('/dashboard/invitations/{invitation}/rsvps', [InvitationEngagementController::class, 'rsvps'])->name('invitation.rsvps.index');
    Route::get('/dashboard/invitations/{invitation}/rsvps/export', [InvitationEngagementController::class, 'exportRsvps'])->name('invitation.rsvps.export');
    Route::get('/dashboard/invitations/{invitation}/wishes', [InvitationEngagementController::class, 'wishes'])->name('invitation.wishes.index');
    Route::patch('/dashboard/invitations/{invitation}/wishes/{wish}', [InvitationEngagementController::class, 'moderateWish'])->name('invitation.wishes.moderate');
    Route::delete('/dashboard/invitations/{invitation}/wishes/{wish}', [InvitationEngagementController::class, 'deleteWish'])->name('invitation.wishes.destroy');
    Route::patch('/dashboard/invitations/{invitation}/engagement-settings', [InvitationSettingsController::class, 'update'])->name('invitation.engagement-settings');
});

Route::get('/invitation/{slug}', [PublicInvitationController::class, 'show'])->name('invitation.public');
Route::post('/invitation/{slug}/rsvp', [InvitationEngagementController::class, 'submitRsvp'])
    ->middleware('throttle:5,1')->name('invitation.rsvp');
Route::post('/invitation/{slug}/wishes', [InvitationEngagementController::class, 'submitWish'])
    ->middleware('throttle:5,1')->name('invitation.wishes');

Route::middleware(['auth', 'active', 'verified', 'role:admin|super-admin', 'admin.activity'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', AdminDashboardController::class)->middleware('permission:dashboard.view')->name('dashboard');

    Route::middleware('permission:users.view')->group(function () {
        Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
        Route::get('/users/{user}', [AdminUserController::class, 'show'])->name('users.show');
    });
    Route::middleware('permission:users.manage')->group(function () {
        Route::patch('/users/{user}/status', [AdminUserController::class, 'updateStatus'])->name('users.status');
        Route::post('/users/{user}/password-reset', [AdminUserController::class, 'sendPasswordReset'])->name('users.password-reset');
    });

    Route::middleware('permission:templates.manage')->group(function () {
        Route::get('/templates', [AdminTemplateController::class, 'index'])->name('templates.index');
        Route::post('/templates', [AdminTemplateController::class, 'store'])->name('templates.store');
        Route::get('/templates/{template}/edit', [AdminTemplateController::class, 'edit'])->name('templates.edit');
        Route::get('/templates/{template}/preview', [AdminTemplateController::class, 'preview'])->name('templates.preview');
        Route::put('/templates/{template}', [AdminTemplateController::class, 'update'])->name('templates.update');
        Route::delete('/templates/{template}', [AdminTemplateController::class, 'destroy'])->name('templates.destroy');
        Route::post('/templates/{template}/duplicate', [AdminTemplateController::class, 'duplicate'])->name('templates.duplicate');
        Route::post('/templates/{template}/archive', [AdminTemplateController::class, 'archive'])->name('templates.archive');
        Route::post('/templates/{template}/publish', [AdminTemplateController::class, 'publish'])->name('templates.publish');
        Route::post('/template-categories', [AdminTemplateController::class, 'categoryStore'])->name('template-categories.store');
        Route::put('/template-categories/{category}', [AdminTemplateController::class, 'categoryUpdate'])->name('template-categories.update');
        Route::delete('/template-categories/{category}', [AdminTemplateController::class, 'categoryDestroy'])->name('template-categories.destroy');
    });

    Route::middleware('permission:music.manage')->group(function () {
        Route::get('/music', [AdminMusicController::class, 'index'])->name('music.index');
        Route::post('/music', [AdminMusicController::class, 'store'])->name('music.store');
        Route::put('/music/{track}', [AdminMusicController::class, 'update'])->name('music.update');
        Route::delete('/music/{track}', [AdminMusicController::class, 'destroy'])->name('music.destroy');
    });

    Route::middleware('permission:packages.manage')->group(function () {
        Route::get('/packages', [AdminCommerceController::class, 'packages'])->name('packages.index');
        Route::post('/packages', [AdminCommerceController::class, 'storePackage'])->name('packages.store');
        Route::put('/packages/{package}', [AdminCommerceController::class, 'updatePackage'])->name('packages.update');
        Route::delete('/packages/{package}', [AdminCommerceController::class, 'destroyPackage'])->name('packages.destroy');
    });

    Route::middleware('permission:vouchers.manage')->group(function () {
        Route::get('/vouchers', [AdminCommerceController::class, 'vouchers'])->name('vouchers.index');
        Route::post('/vouchers', [AdminCommerceController::class, 'storeVoucher'])->name('vouchers.store');
        Route::put('/vouchers/{voucher}', [AdminCommerceController::class, 'updateVoucher'])->name('vouchers.update');
        Route::delete('/vouchers/{voucher}', [AdminCommerceController::class, 'destroyVoucher'])->name('vouchers.destroy');
    });

    Route::middleware('permission:orders.view')->group(function () {
        Route::get('/transactions', [AdminCommerceController::class, 'transactions'])->name('transactions.index');
        Route::get('/transactions/{order}', [AdminCommerceController::class, 'showOrder'])->name('transactions.show');
        Route::get('/transactions/{order}/invoice', [AdminCommerceController::class, 'invoice'])->name('transactions.invoice');
    });
    Route::middleware('permission:payments.verify')->group(function () {
        Route::get('/payments/{payment}/proof', [AdminCommerceController::class, 'paymentProof'])->name('payments.proof');
        Route::post('/payments/{payment}/verify', [AdminCommerceController::class, 'verifyPayment'])->name('payments.verify');
        Route::post('/payments/{payment}/reject', [AdminCommerceController::class, 'rejectPayment'])->name('payments.reject');
    });

    Route::middleware('permission:cms.manage')->group(function () {
        Route::get('/cms', [AdminCmsController::class, 'index'])->name('cms.index');
        Route::post('/cms/{resource}', [AdminCmsController::class, 'store'])->name('cms.store');
        Route::put('/cms/{resource}/{id}', [AdminCmsController::class, 'update'])->whereNumber('id')->name('cms.update');
        Route::delete('/cms/{resource}/{id}', [AdminCmsController::class, 'destroy'])->name('cms.destroy');
        Route::put('/cms/homepage/sections', [AdminCmsController::class, 'updateHomepage'])->name('cms.homepage.update');
        Route::get('/cms/pages/{page}/preview', [AdminCmsController::class, 'previewPage'])->name('cms.pages.preview');
    });

    Route::middleware('permission:settings.manage')->group(function () {
        Route::get('/settings', [AdminCmsController::class, 'settings'])->name('settings.index');
        Route::put('/settings', [AdminCmsController::class, 'updateSettings'])->name('settings.update');
    });
    Route::get('/audit', [AdminCmsController::class, 'audit'])->middleware('permission:audit.view')->name('audit.index');
});

Route::middleware(['auth', 'active', 'verified', 'role:accounting|super-admin', 'permission:accounting.view', 'admin.activity'])
    ->prefix('accounting')->name('accounting.')->group(function () {
        Route::get('/dashboard', [AccountingController::class, 'dashboard'])->name('dashboard');
        Route::get('/revenue', [AccountingController::class, 'revenue'])->name('revenue.index');
        Route::get('/revenue/export', [AccountingController::class, 'export'])->name('revenue.export');
        Route::get('/revenue/{journal}', [AccountingController::class, 'revenueShow'])->name('revenue.show');
        Route::get('/expenses', [AccountingController::class, 'expenses'])->name('expenses.index');
        Route::get('/expenses/{expense}/receipt', [AccountingController::class, 'expenseReceipt'])->name('expenses.receipt');
        Route::get('/ledger', [AccountingController::class, 'ledger'])->name('ledger.index');
        Route::get('/ledger/export', [AccountingController::class, 'export'])->name('ledger.export');
        Route::get('/ledger/{journal}', [AccountingController::class, 'journalShow'])->name('ledger.show');
        Route::get('/reconciliation', [AccountingController::class, 'reconciliation'])->name('reconciliation');
        Route::get('/reports', [AccountingController::class, 'reports'])->name('reports.index');
        Route::get('/reports/export', [AccountingController::class, 'export'])->name('reports.export');

        Route::middleware('permission:accounting.manage')->group(function () {
            Route::post('/expenses', [AccountingController::class, 'storeExpense'])->name('expenses.store');
            Route::put('/expenses/{expense}', [AccountingController::class, 'updateExpense'])->name('expenses.update');
            Route::post('/expenses/{expense}/cancel', [AccountingController::class, 'cancelExpense'])->name('expenses.cancel');
            Route::post('/ledger/{journal}/reverse', [AccountingController::class, 'reverseJournal'])->name('ledger.reverse');
            Route::post('/reconciliation/run', [AccountingController::class, 'runReconciliation'])->name('reconciliation.run');
            Route::patch('/reconciliation/items/{item}', [AccountingController::class, 'reviewReconciliation'])->name('reconciliation.review');
            Route::get('/withdrawals', [AccountingController::class, 'withdrawals'])->name('withdrawals.index');
            Route::post('/withdrawals', [AccountingController::class, 'requestWithdrawal'])->name('withdrawals.store');
            Route::post('/withdrawals/{withdrawal}/cancel', [AccountingController::class, 'cancelWithdrawal'])->name('withdrawals.cancel');
        });
    });

Route::middleware(['auth', 'active', 'verified', 'role:super-admin', 'admin.activity'])
    ->prefix('super')->name('super.')->group(function () {
        Route::get('/roles', [SuperAdminController::class, 'roles'])->middleware('permission:security.manage')->name('roles.index');
        Route::post('/roles', [SuperAdminController::class, 'storeRole'])->middleware('permission:security.manage')->name('roles.store');
        Route::patch('/roles/users/{user}', [SuperAdminController::class, 'assignUserRole'])->middleware('permission:security.manage')->name('roles.assign-user');
        Route::put('/roles/{role}/permissions', [SuperAdminController::class, 'updateRole'])->middleware('permission:security.manage')->name('roles.permissions');
        Route::put('/roles/{role}/name', [SuperAdminController::class, 'renameRole'])->middleware('permission:security.manage')->name('roles.rename');
        Route::delete('/roles/{role}', [SuperAdminController::class, 'destroyRole'])->middleware('permission:security.manage')->name('roles.destroy');

        Route::get('/admins', [SuperAdminController::class, 'admins'])->middleware('permission:users.view')->name('admins.index');
        Route::post('/admins', [SuperAdminController::class, 'storeAdmin'])->middleware('permission:users.manage')->name('admins.store');
        Route::get('/admins/{user}/activity', [SuperAdminController::class, 'adminActivity'])->middleware('permission:users.view')->name('admins.activity');
        Route::put('/admins/{user}', [SuperAdminController::class, 'updateAdmin'])->middleware('permission:users.manage')->name('admins.update');
        Route::post('/admins/{user}/password-reset', [SuperAdminController::class, 'sendAdminPasswordReset'])->middleware('permission:users.manage')->name('admins.password-reset');

        Route::get('/withdrawals', [SuperAdminController::class, 'withdrawals'])->middleware('permission:withdrawals.approve')->name('withdrawals.index');
        Route::post('/withdrawals/{withdrawal}/approve', [SuperAdminController::class, 'approveWithdrawal'])->middleware('permission:withdrawals.approve')->name('withdrawals.approve');
        Route::post('/withdrawals/{withdrawal}/reject', [SuperAdminController::class, 'rejectWithdrawal'])->middleware('permission:withdrawals.approve')->name('withdrawals.reject');
        Route::post('/withdrawals/{withdrawal}/processing', [SuperAdminController::class, 'processWithdrawal'])->middleware('permission:withdrawals.approve')->name('withdrawals.processing');
        Route::post('/withdrawals/{withdrawal}/paid', [SuperAdminController::class, 'payWithdrawal'])->middleware('permission:withdrawals.approve')->name('withdrawals.paid');
        Route::get('/withdrawals/{withdrawal}/proof', [SuperAdminController::class, 'withdrawalProof'])->middleware('permission:withdrawals.approve')->name('withdrawals.proof');

        Route::get('/expenses', [SuperAdminController::class, 'expenses'])->middleware('permission:accounting.view')->name('expenses.index');
        Route::post('/expenses/{expense}/{decision}', [SuperAdminController::class, 'expenseDecision'])
            ->whereIn('decision', ['approve', 'reject'])->middleware('permission:accounting.manage')->name('expenses.decision');
        Route::get('/audit', [SuperAdminController::class, 'audit'])->middleware('permission:audit.view')->name('audit.index');
        Route::get('/security', [SuperAdminController::class, 'security'])->middleware('permission:security.manage')->name('security.index');
        Route::put('/security', [SuperAdminController::class, 'updateSecurity'])->middleware('permission:security.manage')->name('security.update');
        Route::delete('/security/sessions/{fingerprint}', [SuperAdminController::class, 'revokeSession'])->middleware('permission:security.manage')->name('security.sessions.destroy');
    });

Route::get('/sitemap.xml', function () {
    $urls = [
        url('/'),
        url('/templates'),
        url('/pricing'),
        url('/portfolio'),
        url('/faq'),
        url('/contact'),
        url('/how-to'),
    ];

    foreach (Page::query()->where('is_published', true)
        ->where(function ($query) {
            $query->whereNotIn('slug', ['terms', 'privacy'])
                ->orWhere('content', '!=', Page::LEGAL_DRAFT_PLACEHOLDER);
        })
        ->pluck('slug') as $slug) {
        $urls[] = url(in_array($slug, ['terms', 'privacy'], true) ? '/'.$slug : '/pages/'.$slug);
    }

    foreach (Template::query()->where('is_active', true)->pluck('slug') as $slug) {
        $urls[] = url('/templates/'.$slug);
    }

    $xml = '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
    foreach (array_unique($urls) as $url) {
        $xml .= '<url><loc>'.e($url).'</loc><changefreq>weekly</changefreq></url>';
    }
    $xml .= '</urlset>';

    return response($xml, 200, ['Content-Type' => 'application/xml']);
});
