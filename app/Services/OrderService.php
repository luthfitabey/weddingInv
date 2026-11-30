<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Template;
use App\Models\Voucher;
use App\Models\VoucherRedemption;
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
                $this->releaseExpiredReservations($voucher->id);
                $reservedUses = VoucherRedemption::query()
                    ->where('voucher_id', $voucher->id)
                    ->where('status', 'reserved')
                    ->whereHas('order', fn ($query) => $query->where('status', OrderStatus::Pending)->where('expires_at', '>', now()))
                    ->count();
                if ($voucher->quota !== null && $voucher->used_count + $reservedUses >= $voucher->quota) {
                    throw ValidationException::withMessages(['voucher' => 'Kuota voucher sudah habis.']);
                }
                if ($subtotal < (int) $voucher->minimum_order) {
                    throw ValidationException::withMessages(['voucher' => 'Pesanan belum memenuhi minimum voucher.']);
                }
                if ($voucher->per_user_limit !== null && VoucherRedemption::query()
                    ->where('voucher_id', $voucher->id)
                    ->where('user_id', $userId)
                    ->where(function ($query) {
                        $query->where('status', 'redeemed')
                            ->orWhere(fn ($reserved) => $reserved->where('status', 'reserved')
                                ->whereHas('order', fn ($order) => $order->where('status', OrderStatus::Pending)->where('expires_at', '>', now())));
                    })
                    ->count() >= $voucher->per_user_limit) {
                    throw ValidationException::withMessages(['voucher' => 'Anda sudah menggunakan voucher ini sesuai batas yang diizinkan.']);
                }
                if ($voucher->eligible_template_ids && ! in_array($template->id, array_map('intval', $voucher->eligible_template_ids), true)) {
                    throw ValidationException::withMessages(['voucher' => 'Voucher tidak berlaku untuk template ini.']);
                }
                if ($voucher->eligible_category_ids && ! in_array((int) $template->category_id, array_map('intval', $voucher->eligible_category_ids), true)) {
                    throw ValidationException::withMessages(['voucher' => 'Voucher tidak berlaku untuk kategori template ini.']);
                }

                $discount = $voucher->type === 'percentage'
                    ? (int) round($subtotal * ((int) $voucher->value / 100))
                    : (int) $voucher->value;
                if ($voucher->maximum_discount !== null) {
                    $discount = min($discount, (int) $voucher->maximum_discount);
                }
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
            OrderStatusHistory::query()->create([
                'order_id' => $order->id,
                'new_status' => OrderStatus::Pending->value,
                'source' => 'checkout',
                'note' => 'Order dibuat.',
            ]);

            $order->items()->create([
                'template_id' => $template->id,
                'name' => $template->name,
                'unit_price' => $template->price,
                'quantity' => 1,
                'product_type' => 'template',
                'product_snapshot' => [
                    'slug' => $template->slug,
                    'registry_key' => $template->registry_key,
                    'event_type' => $template->event_type,
                    'category' => $template->category?->name,
                    'subtotal' => $subtotal,
                    'discount' => $discount,
                    'total' => $total,
                ],
            ]);

            $order->payments()->create([
                'method' => $method,
                'status' => $method === 'manual' ? 'pending_verification' : 'pending',
            ]);

            if ($voucher) {
                VoucherRedemption::query()->create([
                    'voucher_id' => $voucher->id,
                    'user_id' => $userId,
                    'order_id' => $order->id,
                    'status' => 'reserved',
                ]);
            }

            return $order->load(['items.template', 'payment', 'voucher']);
        });
    }

    private function releaseExpiredReservations(int $voucherId): void
    {
        VoucherRedemption::query()
            ->where('voucher_id', $voucherId)
            ->where('status', 'reserved')
            ->whereHas('order', fn ($query) => $query->where(function ($order) {
                $order->where('status', '!=', OrderStatus::Pending)
                    ->orWhere('expires_at', '<=', now());
            }))
            ->update(['status' => 'released']);
    }
}
