<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\PaymentLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentWebhookService
{
    public function __construct(private readonly AccessService $access) {}

    public function handle(array $payload): void
    {
        $gatewayOrderId = (string) ($payload['order_id'] ?? '');
        $statusCode = (string) ($payload['status_code'] ?? '');
        $grossAmount = (string) ($payload['gross_amount'] ?? '');
        $signature = (string) ($payload['signature_key'] ?? '');
        $serverKey = (string) config('services.midtrans.server_key');
        if ($serverKey === '') {
            throw ValidationException::withMessages(['server_key' => 'Konfigurasi Midtrans belum tersedia.']);
        }

        $expectedSignature = hash('sha512', $gatewayOrderId.$statusCode.$grossAmount.$serverKey);
        if (! hash_equals($expectedSignature, $signature)) {
            throw ValidationException::withMessages(['signature_key' => 'Signature Midtrans tidak valid.']);
        }

        DB::transaction(function () use ($payload, $gatewayOrderId, $statusCode, $grossAmount) {
            $order = Order::query()->where('gateway_order_id', $gatewayOrderId)->lockForUpdate()->first();
            if (! $order) {
                throw ValidationException::withMessages(['order_id' => 'Order tidak ditemukan.']);
            }

            if ((int) $grossAmount !== (int) $order->total) {
                throw ValidationException::withMessages(['gross_amount' => 'Nominal pembayaran tidak cocok.']);
            }

            $payment = $order->payments()->lockForUpdate()->latest('id')->first();
            $idempotencyKey = $gatewayOrderId.':'.$statusCode.':'.$grossAmount.':'.($payload['transaction_id'] ?? '');

            if (PaymentLog::query()->where('idempotency_key', $idempotencyKey)->exists()) {
                return;
            }

            $transactionStatus = (string) ($payload['transaction_status'] ?? '');
            $isFailureStatus = in_array($transactionStatus, ['deny', 'cancel', 'failure', 'expire'], true);
            if ($isFailureStatus && $order->status === OrderStatus::Paid) {
                return;
            }

            PaymentLog::create([
                'payment_id' => $payment->id,
                'idempotency_key' => $idempotencyKey,
                'event' => (string) ($payload['transaction_status'] ?? 'notification'),
                'payload' => $payload,
            ]);

            if (in_array($transactionStatus, ['capture', 'settlement'], true)) {
                if ($order->status === OrderStatus::Paid) {
                    return;
                }
                $order->update([
                    'status' => OrderStatus::Paid,
                    'paid_at' => now(),
                ]);
                $payment->update([
                    'status' => PaymentStatus::Paid,
                    'gateway_payment_type' => $payload['payment_type'] ?? null,
                    'gateway_transaction_id' => $payload['transaction_id'] ?? null,
                    'verified_at' => now(),
                ]);
                $this->access->activatePaidOrder($order);
            } elseif (in_array($transactionStatus, ['deny', 'cancel', 'failure'], true)) {
                if ($order->status === OrderStatus::Paid) {
                    return;
                }
                $order->update(['status' => OrderStatus::Failed]);
                $payment->update(['status' => PaymentStatus::Failed]);
            } elseif ($transactionStatus === 'expire') {
                if ($order->status === OrderStatus::Paid) {
                    return;
                }
                $order->update(['status' => OrderStatus::Expired]);
                $payment->update(['status' => PaymentStatus::Expired]);
            }
        });
    }
}
