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

        if ($settings->has('mail.from_name') && $settings->has('mail.from_address')) {
            config([
                'mail.from.name' => $settings['mail.from_name'],
                'mail.from.address' => $settings['mail.from_address'],
            ]);
        }

        return $next($request);
    }
}
