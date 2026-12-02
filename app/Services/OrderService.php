<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Package;
use App\Models\Template;
use App\Models\User;
use App\Models\UserPackageSubscription;
use App\Models\Voucher;
use App\Models\VoucherRedemption;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function __construct(private readonly AccessService $access) {}

    public function create(int $userId, string $templateSlug, ?string $voucherCode = null, string $method = 'qris'): Order
    {
        return DB::transaction(function () use ($userId, $templateSlug, $voucherCode, $method) {
            $template = Template::query()
                ->where('slug', $templateSlug)
                ->where('is_active', true)
                ->lockForUpdate()
                ->firstOrFail();
            if (! $template->is_premium || (int) $template->price < 1) {
                throw ValidationException::withMessages(['template' => 'Template gratis tidak dapat dibeli melalui checkout.']);
            }
            if ($this->access->canUseTemplate($userId, $template)) {
                throw ValidationException::withMessages(['template' => 'Anda sudah memiliki akses untuk menggunakan template ini.']);
            }
            $subtotal = (int) $template->price;
            [$voucher, $discount] = $this->discount($userId, $subtotal, $voucherCode, $template);

            return $this->makeOrder(
                $userId,
                $subtotal,
                $discount,
                $voucher,
                $method,
                'template',
                [
                    'template_id' => $template->id,
                    'name' => $template->name,
                    'snapshot' => [
                        'slug' => $template->slug,
                        'registry_key' => $template->registry_key,
                        'event_type' => $template->event_type,
                        'category' => $template->category?->name,
                        'usage_quota' => $template->usage_quota,
                    ],
                ]
            );
        });
    }

    public function createPackage(int $userId, string $packageSlug, ?string $voucherCode = null, string $method = 'qris'): Order
    {
        return DB::transaction(function () use ($userId, $packageSlug, $voucherCode, $method) {
            User::query()->whereKey($userId)->lockForUpdate()->firstOrFail();

            $package = Package::query()
                ->with('features')
                ->where('slug', $packageSlug)
                ->where('is_active', true)
                ->lockForUpdate()
                ->firstOrFail();
            if (! $package->duration_days || $package->duration_days < 1) {
                throw ValidationException::withMessages([
                    'package' => 'Paket berbayar harus memiliki durasi subscription yang valid.',
                ]);
            }

            $activePackages = UserPackageSubscription::query()
                ->where('user_id', $userId)
                ->where('status', 'active')
                ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
                ->lockForUpdate()
                ->get();
            $hasOtherActivePackage = $activePackages->contains(
                fn (UserPackageSubscription $subscription) => $subscription->package_id !== $package->id
            );
            $hasIndefiniteSamePackage = $activePackages->contains(
                fn (UserPackageSubscription $subscription) => $subscription->package_id === $package->id
                    && $subscription->expires_at === null
            );
            $hasPendingPackage = Order::query()
                ->where('user_id', $userId)
                ->where('status', OrderStatus::Pending)
                ->where('expires_at', '>', now())
                ->whereHas('items', fn ($items) => $items->where('product_type', 'package'))
                ->exists();
            if ($hasOtherActivePackage || $hasIndefiniteSamePackage || $hasPendingPackage) {
                throw ValidationException::withMessages([
                    'package' => 'Perpanjangan awal hanya tersedia untuk paket yang sama dan memiliki tanggal berakhir. Paket lain dapat dibeli setelah paket aktif berakhir; selesaikan atau tunggu pesanan paket yang masih tertunda.',
                ]);
            }

            $subtotal = (int) $package->current_price;
            if ($subtotal < 1) {
                throw ValidationException::withMessages(['package' => 'Harga paket harus lebih besar dari nol untuk checkout.']);
            }

            [$voucher, $discount] = $this->discount($userId, $subtotal, $voucherCode);

            $order = $this->makeOrder(
                $userId,
                $subtotal,
                $discount,
                $voucher,
                $method,
                'package',
                [
                    'package_id' => $package->id,
                    'name' => $package->name,
                    'snapshot' => [
                        'slug' => $package->slug,
                        'description' => $package->description,
                        'price' => $subtotal,
                        'duration_days' => $package->duration_days,
                        'invitation_quota' => $package->invitation_quota,
                        'guest_quota' => $package->guest_quota,
                        'gallery_quota' => $package->gallery_quota,
                        'template_quota' => $package->template_quota,
                        'features' => $package->features->map(fn ($feature) => [
                            'name' => $feature->name,
                            'is_included' => $feature->is_included,
                        ])->all(),
                    ],
                ]
            );
            UserPackageSubscription::query()->create([
                'user_id' => $userId,
                'package_id' => $package->id,
                'order_id' => $order->id,
                'status' => 'pending',
            ]);

            return $order;
        });
    }

    private function makeOrder(
        int $userId,
        int $subtotal,
        int $discount,
        ?Voucher $voucher,
        string $method,
        string $productType,
        array $product
    ): Order {
        $total = max(0, $subtotal - $discount);
        if ($total < 1) {
            throw ValidationException::withMessages(['voucher' => 'Total pembayaran harus lebih besar dari nol.']);
        }
        $invoiceNumber = 'INV-'.now()->format('Ymd').'-'.Str::ulid();
        $gatewayOrderId = 'ELR-'.$invoiceNumber.'-'.bin2hex(random_bytes(4));

        $order = Order::query()->create([
            'user_id' => $userId,
            'invoice_number' => $invoiceNumber,
            'gateway_order_id' => $gatewayOrderId,
            'status' => OrderStatus::Pending,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'total' => $total,
            'voucher_id' => $voucher?->id,
            'voucher_code_snapshot' => $voucher?->code,
            'expires_at' => now()->addHours(24),
        ]);
        OrderStatusHistory::query()->create([
            'order_id' => $order->id,
            'new_status' => OrderStatus::Pending->value,
            'source' => 'checkout',
            'note' => 'Order dibuat.',
        ]);

        $order->items()->create([
            'template_id' => $product['template_id'] ?? null,
            'package_id' => $product['package_id'] ?? null,
            'name' => $product['name'],
            'unit_price' => $subtotal,
            'quantity' => 1,
            'product_type' => $productType,
            'product_snapshot' => $product['snapshot'] + [
                'product_type' => $productType,
                'unit_price' => $subtotal,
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

        return $order->load(['items.template', 'items.package', 'payment', 'voucher']);
    }

    private function discount(int $userId, int $subtotal, ?string $voucherCode, ?Template $template = null): array
    {
        if (! $voucherCode) {
            return [null, 0];
        }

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
        if ($template) {
            if ($voucher->eligible_template_ids && ! in_array($template->id, array_map('intval', $voucher->eligible_template_ids), true)) {
                throw ValidationException::withMessages(['voucher' => 'Voucher tidak berlaku untuk template ini.']);
            }
            if ($voucher->eligible_category_ids && ! in_array((int) $template->category_id, array_map('intval', $voucher->eligible_category_ids), true)) {
                throw ValidationException::withMessages(['voucher' => 'Voucher tidak berlaku untuk kategori template ini.']);
            }
        } elseif ($voucher->eligible_template_ids || $voucher->eligible_category_ids) {
            throw ValidationException::withMessages(['voucher' => 'Voucher ini hanya berlaku untuk template tertentu.']);
        }

        $discount = $voucher->type === 'percentage'
            ? (int) round($subtotal * ((int) $voucher->value / 100))
            : (int) $voucher->value;
        if ($voucher->maximum_discount !== null) {
            $discount = min($discount, (int) $voucher->maximum_discount);
        }

        return [$voucher, min($discount, $subtotal)];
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
