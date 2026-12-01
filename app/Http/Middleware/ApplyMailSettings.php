<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ApplyMailSettings
{
    public function handle(Request $request, Closure $next): Response
    {
        $settings = Setting::query()
            ->whereIn('key', ['mail.from_name', 'mail.from_address'])
            ->pluck('value', 'key');

        $configuredAddress = trim((string) config('mail.from.address'));
        $settingAddress = trim((string) $settings->get('mail.from_address'));
        $fromAddress = filter_var($settingAddress, FILTER_VALIDATE_EMAIL)
            ? $settingAddress
            : $configuredAddress;

        if (! filter_var($fromAddress, FILTER_VALIDATE_EMAIL)) {
            return $next($request);
        }

        $configuredName = trim((string) config('mail.from.name'));
        $settingName = trim((string) $settings->get('mail.from_name'));
        $fromName = $settingName !== '' ? $settingName : $configuredName;

        config([
            'mail.from.name' => $fromName !== '' ? $fromName : config('app.name'),
            'mail.from.address' => $fromAddress,
        ]);

        return $next($request);
    }
}
