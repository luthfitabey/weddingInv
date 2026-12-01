<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Log;

class PaymentMethodService
{
    private const SUPPORTED_METHODS = ['qris', 'va', 'ewallet', 'manual'];

    public function enabledMethods(): array
    {
        $configured = Setting::query()->where('key', 'payment.enabled_methods')->value('value');
        if ($configured === null || $configured === '') {
            return [];
        }

        $methods = json_decode($configured, true);
        if (! is_array($methods)) {
            Log::warning('Invalid payment.enabled_methods setting; checkout methods are disabled.');

            return [];
        }

        $enabled = array_values(array_intersect(self::SUPPORTED_METHODS, $methods));
        $midtransConfigured = trim((string) config('services.midtrans.server_key')) !== '';

        return array_values(array_filter(
            $enabled,
            fn (string $method): bool => $method === 'manual' || $midtransConfigured
        ));
    }

    public function labels(): array
    {
        return [
            'qris' => 'QRIS',
            'va' => 'Virtual Account',
            'ewallet' => 'E-Wallet',
            'manual' => 'Transfer Manual',
        ];
    }
}
