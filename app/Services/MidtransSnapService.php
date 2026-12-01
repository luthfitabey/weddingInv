<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class MidtransSnapService
{
    /**
     * @throws ValidationException
     */
    public function createTransaction(Order $order): Payment
    {
        if ($order->status !== OrderStatus::Pending || ($order->expires_at && $order->expires_at->lte(now()))) {
            throw ValidationException::withMessages(['payment' => 'Pesanan ini tidak lagi dapat dibayar.']);
        }

        $payment = $order->payment()->firstOrFail();
        if ($payment->method === 'manual') {
            throw ValidationException::withMessages(['payment' => 'Pesanan ini menggunakan pembayaran manual.']);
        }

        if ($payment->snap_redirect_url) {
            return $payment;
        }

        $serverKey = (string) config('services.midtrans.server_key');
        if ($serverKey === '') {
            throw ValidationException::withMessages(['payment' => 'Pembayaran Midtrans belum dikonfigurasi. Hubungi admin atau coba lagi nanti.']);
        }

        $production = (bool) config('services.midtrans.is_production');
        $endpoint = $production
            ? 'https://app.midtrans.com/snap/v1/transactions'
            : 'https://app.sandbox.midtrans.com/snap/v1/transactions';
        $allowedMethods = match ($payment->method) {
            'qris' => ['other_qris'],
            'va' => ['bank_transfer'],
            'ewallet' => ['gopay', 'ovo', 'dana', 'shopeepay'],
            default => [],
        };
        if ($allowedMethods === []) {
            throw ValidationException::withMessages(['payment' => 'Metode pembayaran Midtrans tidak valid.']);
        }

        $nameParts = preg_split('/\s+/', trim($order->user->name), 2) ?: [];
        $payload = [
            'transaction_details' => [
                'order_id' => $order->gateway_order_id,
                'gross_amount' => $order->total,
            ],
            'item_details' => [[
                'id' => $order->invoice_number,
                'price' => $order->total,
                'quantity' => 1,
                'name' => 'Undangan digital '.$order->invoice_number,
            ]],
            'customer_details' => [
                'first_name' => $nameParts[0] ?? $order->user->name,
                'last_name' => $nameParts[1] ?? '',
                'email' => $order->user->email,
                'phone' => $order->user->whatsapp,
            ],
            'enabled_payments' => $allowedMethods,
            'callbacks' => [
                'finish' => rtrim((string) config('app.url'), '/').route('purchase.status', $order, false),
            ],
        ];

        try {
            $response = Http::acceptJson()
                ->asJson()
                ->withBasicAuth($serverKey, '')
                ->connectTimeout(5)
                ->timeout(15)
                ->post($endpoint, $payload);
        } catch (ConnectionException $exception) {
            Log::warning('Midtrans Snap transaction request could not connect.', [
                'order_id' => $order->id,
                'exception' => $exception::class,
            ]);

            throw ValidationException::withMessages(['payment' => 'Layanan pembayaran sedang tidak dapat dijangkau. Pesanan tetap tersimpan; coba lagi dari halaman instruksi pembayaran.']);
        }

        $responseData = $response->json();
        $token = is_array($responseData) ? ($responseData['token'] ?? null) : null;
        $redirectUrl = is_array($responseData) ? ($responseData['redirect_url'] ?? null) : null;
        $expectedHost = $production ? 'app.midtrans.com' : 'app.sandbox.midtrans.com';
        $redirectParts = is_string($redirectUrl) ? parse_url($redirectUrl) : false;
        $validRedirect = is_array($redirectParts)
            && ($redirectParts['scheme'] ?? null) === 'https'
            && ($redirectParts['host'] ?? null) === $expectedHost;

        if (! $response->successful() || ! is_string($token) || $token === '' || ! $validRedirect) {
            Log::warning('Midtrans Snap transaction was rejected or returned an invalid response.', [
                'order_id' => $order->id,
                'http_status' => $response->status(),
            ]);

            throw ValidationException::withMessages(['payment' => 'Midtrans tidak dapat membuat halaman pembayaran. Pesanan tetap tersimpan; coba lagi atau hubungi admin.']);
        }

        $payment->update([
            'snap_token' => $token,
            'snap_redirect_url' => $redirectUrl,
        ]);

        return $payment->refresh();
    }
}
