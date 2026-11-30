<?php

use App\Http\Controllers\MockupController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\TemplatePreviewController;
use App\Http\Controllers\AdminTemplateController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\MidtransWebhookController;
use App\Models\Template;
use Illuminate\Support\Facades\Route;

if (app()->environment('local')) {
    Route::get('/', [MockupController::class, 'index'])->name('landing.mockups');
} else {
    Route::get('/', [PublicController::class, 'home'])->name('public.home');
}

Route::get('/home', [PublicController::class, 'home'])->name('public.home');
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

Route::get('/robots.txt', fn () => response("# Elora Invitation\nUser-agent: *\nAllow: /\nSitemap: ".url('/sitemap.xml')."\n", 200, ['Content-Type' => 'text/plain']));

Route::post('/webhooks/midtrans', MidtransWebhookController::class)->name('webhooks.midtrans');

Route::middleware(['auth'])->group(function () {
    Route::get('/checkout/{slug}', [CheckoutController::class, 'create'])->name('purchase.checkout');
    Route::post('/checkout', [CheckoutController::class, 'store'])->name('purchase.store');
    Route::get('/payments', [CheckoutController::class, 'payments'])->name('purchase.payments');
    Route::get('/orders/{order}/instruction', [CheckoutController::class, 'instruction'])->name('purchase.instruction');
    Route::get('/orders/{order}/manual', [CheckoutController::class, 'manual'])->name('purchase.manual');
    Route::post('/orders/{order}/manual', [CheckoutController::class, 'uploadManual'])->name('purchase.manual.upload');
    Route::get('/orders/{order}/status', [CheckoutController::class, 'status'])->name('purchase.status');
    Route::get('/orders/{order}/invoice', [CheckoutController::class, 'invoice'])->name('purchase.invoice');
});

Route::middleware(['auth'])->prefix('admin')->name('admin.')->group(function () {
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
