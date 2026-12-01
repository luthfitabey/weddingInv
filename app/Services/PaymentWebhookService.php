<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\PaymentLog;
use App\Models\UserPackageSubscription;
use App\Models\Voucher;
use App\Models\VoucherRedemption;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentWebhookService
{
    public function __construct(
        private readonly AccessService $access,
        private readonly FinancialLedgerService $ledger,
    ) {}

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

            if (! $this->amountMatches($grossAmount, $order->total)) {
                throw ValidationException::withMessages(['gross_amount' => 'Nominal pembayaran tidak cocok.']);
            }

            $payment = $order->payments()->lockForUpdate()->latest('id')->first();
            if (! $payment || $payment->method === 'manual') {
                throw ValidationException::withMessages(['order_id' => 'Order ini tidak menggunakan pembayaran Midtrans.']);
            }
            $transactionStatus = (string) ($payload['transaction_status'] ?? '');
            $fraudStatus = (string) ($payload['fraud_status'] ?? '');
            $idempotencyKey = 'midtrans:'.hash('sha256', implode('|', [
                $gatewayOrderId,
                $statusCode,
                $grossAmount,
                (string) ($payload['transaction_id'] ?? ''),
                $transactionStatus,
                $fraudStatus,
            ]));

            if (PaymentLog::query()->where('idempotency_key', $idempotencyKey)->exists()) {
                return;
            }

            $safePayload = array_intersect_key($payload, array_flip([
                'order_id', 'status_code', 'gross_amount', 'transaction_status',
                'transaction_id', 'payment_type', 'transaction_time', 'fraud_status',
            ]));
            PaymentLog::create([
                'payment_id' => $payment->id,
                'idempotency_key' => $idempotencyKey,
                'event' => (string) ($payload['transaction_status'] ?? 'notification'),
                'payload' => $safePayload,
            ]);

            if ($order->status !== OrderStatus::Pending) {
                return;
            }

            $isSuccessfulStatus = $transactionStatus === 'settlement'
                || ($transactionStatus === 'capture' && $fraudStatus === 'accept');
            if ($isSuccessfulStatus) {
                if ($order->expires_at && $order->expires_at->lte(now())) {
                    $previousStatus = $order->status->value;
                    $order->update(['status' => OrderStatus::Expired]);
                    $payment->update(['status' => PaymentStatus::Expired]);
                    OrderStatusHistory::query()->create([
                        'order_id' => $order->id,
                        'previous_status' => $previousStatus,
                        'new_status' => OrderStatus::Expired->value,
                        'source' => 'midtrans',
                        'note' => 'Pembayaran berhasil diterima setelah masa berlaku order berakhir; entitlement tidak diberikan.',
                    ]);
                    $this->releaseVoucher($order->id);
                    $this->updatePendingSubscriptionStatus($order->id, 'expired');

                    return;
                }
                $previousStatus = $order->status->value;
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
                $this->ledger->recordRevenue($order, $payment);
                OrderStatusHistory::query()->create([
                    'order_id' => $order->id,
                    'previous_status' => $previousStatus,
                    'new_status' => OrderStatus::Paid->value,
                    'source' => 'midtrans',
                    'note' => 'Status diperbarui dari notifikasi Midtrans tervalidasi.',
                ]);
                $this->redeemVoucher($order->id);
                $this->access->activatePaidOrder($order);
            } elseif (in_array($transactionStatus, ['deny', 'cancel', 'failure'], true)) {
                $previousStatus = $order->status->value;
                $order->update(['status' => OrderStatus::Failed]);
                $payment->update(['status' => PaymentStatus::Failed]);
                OrderStatusHistory::query()->create([
                    'order_id' => $order->id,
                    'previous_status' => $previousStatus,
                    'new_status' => OrderStatus::Failed->value,
                    'source' => 'midtrans',
                    'note' => 'Status diperbarui dari notifikasi Midtrans tervalidasi.',
                ]);
                $this->releaseVoucher($order->id);
                $this->updatePendingSubscriptionStatus($order->id, 'cancelled');
            } elseif ($transactionStatus === 'expire') {
                $previousStatus = $order->status->value;
                $order->update(['status' => OrderStatus::Expired]);
                $payment->update(['status' => PaymentStatus::Expired]);
                OrderStatusHistory::query()->create([
                    'order_id' => $order->id,
                    'previous_status' => $previousStatus,
                    'new_status' => OrderStatus::Expired->value,
                    'source' => 'midtrans',
                    'note' => 'Status diperbarui dari notifikasi Midtrans tervalidasi.',
                ]);
                $this->releaseVoucher($order->id);
                $this->updatePendingSubscriptionStatus($order->id, 'expired');
            }
        });
    }

    private function amountMatches(string $receivedAmount, int $expectedAmount): bool
    {
        if (! preg_match('/^\d+(?:\.\d{1,2})?$/D', $receivedAmount)) {
            return false;
        }

        [$whole, $fraction] = array_pad(explode('.', $receivedAmount, 2), 2, '');
        $receivedMinorUnits = ltrim($whole.str_pad($fraction, 2, '0'), '0') ?: '0';
        $expectedMinorUnits = (string) ($expectedAmount * 100);

        return $receivedMinorUnits === $expectedMinorUnits;
    }

    private function redeemVoucher(int $orderId): void
    {
        $redemption = VoucherRedemption::query()->where('order_id', $orderId)->lockForUpdate()->first();
        if (! $redemption || $redemption->status !== 'reserved') {
            return;
        }

        $redemption->update(['status' => 'redeemed']);
        Voucher::query()->whereKey($redemption->voucher_id)->increment('used_count');
    }

    private function releaseVoucher(int $orderId): void
    {
        VoucherRedemption::query()
            ->where('order_id', $orderId)
            ->where('status', 'reserved')
            ->lockForUpdate()
            ->update(['status' => 'released']);
    }

    private function updatePendingSubscriptionStatus(int $orderId, string $status): void
    {
        UserPackageSubscription::query()
            ->where('order_id', $orderId)
            ->where('status', 'pending')
            ->update(['status' => $status]);
    }
}
