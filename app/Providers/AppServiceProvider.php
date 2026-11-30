<?php

namespace App\Providers;

use App\Models\User;
use App\Services\AuditActivityLogger;
use App\Services\PublicCmsService;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Event::listen(Login::class, function (Login $event): void {
            if ($event->user instanceof User && $event->user->hasAnyRole(['admin', 'super-admin', 'accounting'])) {
                app(AuditActivityLogger::class)->record($event->user, 'auth.login.succeeded', User::class, $event->user->id, [
                    'guard' => $event->guard,
                ], request());
            }
        });
        Event::listen(Logout::class, function (Logout $event): void {
            if ($event->user instanceof User && $event->user->hasAnyRole(['admin', 'super-admin', 'accounting'])) {
                app(AuditActivityLogger::class)->record($event->user, 'auth.logout', User::class, $event->user->id, [
                    'guard' => $event->guard,
                ], request());
            }
        });
        Event::listen(Failed::class, function (Failed $event): void {
            $email = $event->credentials['email'] ?? null;
            app(AuditActivityLogger::class)->record(null, 'auth.login.failed', null, null, [
                'email' => is_string($email) ? mb_substr($email, 0, 255) : null,
                'guard' => $event->guard,
            ], request());
        });

        View::composer('layouts.public', function ($view): void {
            $view->with('siteSettings', app(PublicCmsService::class)->settings());
        });
    }
}
