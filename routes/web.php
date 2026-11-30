<?php

use App\Enums\InvitationStatus;
use App\Http\Controllers\AdminTemplateController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\MidtransWebhookController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\TemplatePreviewController;
use App\Http\Controllers\UserInvitationController;
use App\Models\Invitation;
use App\Models\Template;
use App\Services\InvitationRenderer;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicController::class, 'home'])->name('public.home');

Route::get('/home', [PublicController::class, 'home'])->name('public.home.alias');
Route::get('/templates', [PublicController::class, 'catalog'])->name('public.templates');
Route::get('/preview/template/{slug}', [TemplatePreviewController::class, 'publicPreview'])
    ->whereIn('slug', array_keys(config('invitation_templates', [])))
    ->name('public.template.preview');
Route::get('/templates/{slug}', [PublicController::class, 'template'])->name('public.template');
Route::get('/pricing', [PublicController::class, 'pricing'])->name('public.pricing');
Route::get('/portfolio', [PublicController::class, 'portfolio'])->name('public.portfolio');
Route::get('/faq', [PublicController::class, 'faq'])->name('public.faq');
Route::get('/how-to', fn () => view('mockup.public.how-to'))->name('public.how-to');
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

    return redirect()->route('dashboard')->with('status', 'Email berhasil diverifikasi.');
})->middleware(['auth', 'signed', 'throttle:6,1'])->name('verification.verify');
Route::post('/email/verification-notification', [AuthController::class, 'resendVerification'])
    ->middleware(['auth', 'throttle:6,1'])->name('verification.send');

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/dashboard', [AuthController::class, 'dashboard'])->name('dashboard');
    Route::get('/dashboard/super-admin', fn () => view('dashboard.role', ['title' => 'Super Admin Dashboard']))
        ->middleware('role:super-admin')->name('dashboard.super-admin');
    Route::get('/dashboard/admin', fn () => view('dashboard.role', ['title' => 'Admin Dashboard']))
        ->middleware('role:admin|super-admin')->name('dashboard.admin');
    Route::get('/dashboard/accounting', fn () => view('dashboard.role', ['title' => 'Accounting Dashboard']))
        ->middleware('role:accounting')->name('dashboard.accounting');
    Route::get('/dashboard/user', fn () => view('dashboard.role', ['title' => 'User Dashboard']))
        ->middleware('role:user')->name('dashboard.user');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/photo', [ProfileController::class, 'updatePhoto'])->name('profile.photo');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
});

Route::get('/robots.txt', fn () => response("# Elora Invitation\nUser-agent: *\nAllow: /\nSitemap: ".url('/sitemap.xml')."\n", 200, ['Content-Type' => 'text/plain']));

Route::post('/webhooks/midtrans', MidtransWebhookController::class)->name('webhooks.midtrans');

Route::middleware(['auth', 'active', 'verified'])->group(function () {
    Route::get('/checkout/{slug}', [CheckoutController::class, 'create'])->name('purchase.checkout');
    Route::post('/checkout', [CheckoutController::class, 'store'])->name('purchase.store');
    Route::get('/payments', [CheckoutController::class, 'payments'])->name('purchase.payments');
    Route::get('/orders/{order}/instruction', [CheckoutController::class, 'instruction'])->name('purchase.instruction');
    Route::get('/orders/{order}/manual', [CheckoutController::class, 'manual'])->name('purchase.manual');
    Route::post('/orders/{order}/manual', [CheckoutController::class, 'uploadManual'])->name('purchase.manual.upload');
    Route::get('/orders/{order}/status', [CheckoutController::class, 'status'])->name('purchase.status');
    Route::get('/orders/{order}/invoice', [CheckoutController::class, 'invoice'])->name('purchase.invoice');
});

Route::middleware(['auth', 'active', 'verified'])->group(function () {
    Route::get('/dashboard/invitations', [UserInvitationController::class, 'index'])->name('invitation.index');
    Route::post('/dashboard/invitations', [UserInvitationController::class, 'create'])->name('invitation.create');
    Route::get('/dashboard/invitations/{invitation}/editor', [UserInvitationController::class, 'editor'])->name('invitation.editor');
    Route::put('/dashboard/invitations/{invitation}/tabs/{tab}', [UserInvitationController::class, 'saveTab'])->name('invitation.tab.save');
    Route::post('/dashboard/invitations/{invitation}/publish', [UserInvitationController::class, 'publish'])->name('invitation.publish');
    Route::post('/dashboard/invitations/{invitation}/unpublish', [UserInvitationController::class, 'unpublish'])->name('invitation.unpublish');
    Route::delete('/dashboard/invitations/{invitation}', [UserInvitationController::class, 'destroy'])->name('invitation.destroy');
});

Route::get('/invitation/{slug}', function (string $slug, InvitationRenderer $renderer) {
    $invitation = Cache::remember('invitation.public.'.$slug, now()->addMinutes(30), function () use ($slug) {
        $record = Invitation::query()
            ->with(['template:id,registry_key,slug', 'contents', 'events', 'stories', 'galleries', 'music', 'giftAccounts'])
            ->where('slug', $slug)
            ->where('status', InvitationStatus::Published)
            ->first();

        if (! $record) {
            return null;
        }

        $contents = $record->contents->keyBy('tab');
        $main = $contents->get('data-utama')?->data ?? [];
        $seo = $contents->get('seo-url')?->data ?? [];

        return [
            'title' => $main['title'] ?? $record->title,
            'slug' => $record->slug,
            'event_type' => $record->event_type,
            'guest_name' => request('to') ?: $record->guest_name,
            'couple' => $contents->get('profil-pasangan-pengundang')?->data['couple'] ?? [
                ['name' => 'Nama Mempelai Pria', 'nickname' => 'Mempelai Pria', 'parents' => 'Putra dari kedua orang tua', 'photo' => null, 'instagram' => '@mempelai-pria'],
                ['name' => 'Nama Mempelai Wanita', 'nickname' => 'Mempelai Wanita', 'parents' => 'Putri dari kedua orang tua', 'photo' => null, 'instagram' => '@mempelai-wanita'],
            ],
            'events' => ($record->events->isEmpty() ? collect([[
                'type' => 'Akad',
                'name' => 'Akad Nikah',
                'starts_at' => '12 Desember 2026, 08.00 WIB',
                'venue_name' => 'Lokasi Acara',
                'address' => 'Alamat acara akan ditampilkan di sini',
                'maps_url' => '#',
            ]]) : $record->events)->map(fn ($event) => is_array($event) ? $event : [
                'type' => $event->type,
                'name' => $event->name,
                'starts_at' => $event->starts_at?->format('d F Y, H.i').' WIB',
                'venue_name' => $event->venue_name,
                'address' => $event->address,
                'maps_url' => $event->maps_url,
            ])->all(),
            'stories' => $record->stories->map(fn ($story) => [
                'title' => $story->title,
                'date_label' => $story->date_label,
                'body' => $story->body,
                'image' => $story->image_path,
            ])->all(),
            'gallery' => $record->galleries->map(fn ($photo) => [
                'path' => $photo->path,
                'caption' => $photo->caption,
            ])->all(),
            'music' => $record->music->map(fn ($music) => [
                'title' => $music->title,
                'path' => $music->path,
                'autoplay' => $music->autoplay,
            ])->first() ?? ['title' => null, 'path' => null, 'autoplay' => false],
            'rsvp_enabled' => true,
            'wishes' => [],
            'gift_accounts' => $record->giftAccounts->map(fn ($gift) => [
                'type' => $gift->type,
                'provider_name' => $gift->provider_name,
                'account_number' => $gift->account_number,
                'account_name' => $gift->account_name,
                'qris_path' => $gift->qris_path,
            ])->all(),
            'theme' => $contents->get('pengaturan-tampilan')?->data['theme'] ?? [],
            'seo' => [
                'title' => $seo['seo_title'] ?? $record->title,
                'description' => $seo['seo_description'] ?? 'Undangan digital Elora Invitation.',
                'og_image' => null,
            ],
        ];
    });

    abort_if($invitation === null, 404);

    $record = Invitation::query()->where('slug', $slug)->firstOrFail();

    return $renderer->render($record->template->registry_key, $invitation);
})->name('invitation.public');

Route::middleware(['auth', 'active', 'verified', 'role:admin|super-admin', 'permission:templates.manage'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/templates', [AdminTemplateController::class, 'index'])->name('templates.index');
    Route::post('/templates', [AdminTemplateController::class, 'store'])->name('templates.store');
    Route::put('/templates/{template}', [AdminTemplateController::class, 'update'])->name('templates.update');
    Route::delete('/templates/{template}', [AdminTemplateController::class, 'destroy'])->name('templates.destroy');
    Route::post('/templates/{template}/duplicate', [AdminTemplateController::class, 'duplicate'])->name('templates.duplicate');
    Route::post('/templates/{template}/archive', [AdminTemplateController::class, 'archive'])->name('templates.archive');
    Route::post('/template-categories', [AdminTemplateController::class, 'categoryStore'])->name('template-categories.store');
    Route::put('/template-categories/{category}', [AdminTemplateController::class, 'categoryUpdate'])->name('template-categories.update');
    Route::delete('/template-categories/{category}', [AdminTemplateController::class, 'categoryDestroy'])->name('template-categories.destroy');
});
Route::get('/sitemap.xml', function () {
    $urls = [
        url('/'),
        url('/templates'),
        url('/pricing'),
        url('/portfolio'),
        url('/faq'),
        url('/contact'),
        url('/terms'),
        url('/privacy'),
    ];

    foreach (Template::query()->where('is_active', true)->pluck('slug') as $slug) {
        $urls[] = url('/templates/'.$slug);
    }

    $xml = '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
    foreach ($urls as $url) {
        $xml .= '<url><loc>'.e($url).'</loc><changefreq>weekly</changefreq></url>';
    }
    $xml .= '</urlset>';

    return response($xml, 200, ['Content-Type' => 'application/xml']);
});
