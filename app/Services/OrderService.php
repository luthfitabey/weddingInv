<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Template;
use App\Models\Voucher;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function create(int $userId, string $templateSlug, ?string $voucherCode = null, string $method = 'qris'): Order
    {
        return DB::transaction(function () use ($userId, $templateSlug, $voucherCode, $method) {
            $template = Template::query()->where('slug', $templateSlug)->where('is_active', true)->lockForUpdate()->firstOrFail();
            $subtotal = (int) $template->price;
            $discount = 0;
            $voucher = null;

            if ($voucherCode) {
                $voucher = Voucher::query()->where('code', strtoupper(trim($voucherCode)))
                    ->where('is_active', true)
                    ->lockForUpdate()
                    ->first();

                if (! $voucher || ($voucher->starts_at && now()->lt($voucher->starts_at)) || ($voucher->expires_at && now()->gt($voucher->expires_at))) {
                    throw ValidationException::withMessages(['voucher' => 'Voucher tidak tersedia atau sudah kedaluwarsa.']);
                }
                if ($voucher->quota !== null && $voucher->used_count >= $voucher->quota) {
                    throw ValidationException::withMessages(['voucher' => 'Kuota voucher sudah habis.']);
                }
                if ($subtotal < (int) $voucher->minimum_order) {
                    throw ValidationException::withMessages(['voucher' => 'Pesanan belum memenuhi minimum voucher.']);
                }

                $discount = $voucher->type === 'percentage'
                    ? (int) round($subtotal * ((int) $voucher->value / 100))
                    : (int) $voucher->value;
                $discount = min($discount, $subtotal);
            }

            $total = max(0, $subtotal - $discount);
            $invoiceNumber = 'INV-'.now()->format('Ymd').'-'.str_pad((string) (int) (Order::max('id') + 1), 6, '0', STR_PAD_LEFT);
            $gatewayOrderId = 'ELR-'.$invoiceNumber.'-'.bin2hex(random_bytes(4));

            $order = Order::create([
                'user_id' => $userId,
                'invoice_number' => $invoiceNumber,
                'gateway_order_id' => $gatewayOrderId,
                'status' => OrderStatus::Pending,
                'subtotal' => $subtotal,
                'discount' => $discount,
                'total' => $total,
                'voucher_id' => $voucher?->id,
                'expires_at' => now()->addHours(24),
            ]);

            $order->items()->create([
                'template_id' => $template->id,
                'name' => $template->name,
                'unit_price' => $template->price,
                'quantity' => 1,
            ]);

            $order->payments()->create([
                'method' => $method,
                'status' => $method === 'manual' ? 'pending_verification' : 'pending',
            ]);

            if ($voucher) {
                $voucher->increment('used_count');
            }

            return $order->load(['items.template', 'payment', 'voucher']);
        });
    }
}
