<?php

namespace App\Services;

use App\Models\Invitation;
use App\Models\Order;
use App\Models\Package;
use App\Models\Template;
use App\Models\User;
use App\Models\UserPackageSubscription;
use App\Models\UserTemplateAccess;
use App\Models\UserTemplateEntitlement;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AccessService
{
    public function accessibleTemplates(int $userId): Collection
    {
        $entitledTemplateIds = UserTemplateEntitlement::query()
            ->where('user_id', $userId)
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->select('template_id');
        $legacyTemplateIds = UserTemplateAccess::query()
            ->where('user_id', $userId)
            ->where(fn ($query) => $query->whereNull('order_id')
                ->orWhereHas('order', fn ($order) => $order->where('status', 'paid')))
            ->select('template_id');

        return Template::query()
            ->where('is_active', true)
            ->where(fn ($query) => $query->whereIn('id', $entitledTemplateIds)
                ->orWhereIn('id', $legacyTemplateIds))
            ->with('category')
            ->orderBy('name')
            ->get();
    }

    public function hasTemplateAccess(int $userId, Template $template): bool
    {
        if (! $template->is_active) {
            return false;
        }

        return UserTemplateEntitlement::query()
            ->where('user_id', $userId)
            ->where('template_id', $template->id)
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->exists()
            || UserTemplateAccess::query()
                ->where('user_id', $userId)
                ->where('template_id', $template->id)
                ->where(fn ($query) => $query->whereNull('order_id')
                    ->orWhereHas('order', fn ($order) => $order->where('status', 'paid')))
                ->exists();
    }

    public function canUseTemplate(int $userId, Template $template): bool
    {
        if ($this->hasAvailableTemplateEntitlement($userId, $template)) {
            return true;
        }

        if ($this->hasUnclaimedLegacyTemplateAccess($userId, $template)) {
            return true;
        }

        if (! $template->is_premium || (int) $template->price === 0) {
            return ! $this->hasTemplateAccess($userId, $template);
        }

        return $this->hasAvailablePackageTemplateQuota($userId);
    }

    public function claimTemplate(int $userId, Template $template): void
    {
        DB::transaction(function () use ($userId, $template): void {
            $template = Template::query()->whereKey($template->id)->lockForUpdate()->firstOrFail();
            if (! $template->is_active) {
                throw ValidationException::withMessages(['template' => 'Template ini sedang tidak tersedia.']);
            }

            $entitlements = UserTemplateEntitlement::query()
                ->where('user_id', $userId)
                ->where('template_id', $template->id)
                ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
                ->orderBy('activated_at')
                ->lockForUpdate()
                ->get();
            $availableEntitlement = $entitlements->first(
                fn (UserTemplateEntitlement $entitlement): bool => $entitlement->used_count < $entitlement->usage_limit
            );
            if ($availableEntitlement) {
                $availableEntitlement->increment('used_count');

                return;
            }

            if (! $template->is_premium || (int) $template->price === 0) {
                $freeEntitlement = UserTemplateEntitlement::query()
                    ->where('user_id', $userId)
                    ->where('template_id', $template->id)
                    ->where('source', 'free')
                    ->where('source_id', $template->id)
                    ->lockForUpdate()
                    ->first();

                if ($freeEntitlement) {
                    throw ValidationException::withMessages([
                        'template' => 'Kuota penggunaan template ini telah habis. Pilih template lain atau hubungi admin.',
                    ]);
                }

                UserTemplateEntitlement::query()->create([
                    'user_id' => $userId,
                    'template_id' => $template->id,
                    'source' => 'free',
                    'source_id' => $template->id,
                    'activated_at' => now(),
                    'usage_limit' => $template->usage_quota,
                    'used_count' => 1,
                ]);

                return;
            }

            $legacyAccess = UserTemplateAccess::query()
                ->where('user_id', $userId)
                ->where('template_id', $template->id)
                ->where(fn ($query) => $query->whereNull('order_id')
                    ->orWhereHas('order', fn ($order) => $order->where('status', 'paid')))
                ->lockForUpdate()
                ->first();
            if ($legacyAccess && $entitlements->isEmpty()) {
                $legacyEntitlement = UserTemplateEntitlement::query()->firstOrCreate(
                    [
                        'user_id' => $userId,
                        'template_id' => $template->id,
                        'source' => 'legacy_access',
                        'source_id' => $legacyAccess->id,
                    ],
                    [
                        'activated_at' => now(),
                        'usage_limit' => $template->usage_quota,
                        'used_count' => 0,
                    ]
                );
                if ($legacyEntitlement->used_count < $legacyEntitlement->usage_limit) {
                    $legacyEntitlement->increment('used_count');

                    return;
                }
            }

            $subscriptions = $this->activePackageSubscriptions($userId, true);
            foreach ($subscriptions as $subscription) {
                $templateQuota = $subscription->quota('template_quota');
                if ($templateQuota === null || $this->usedPackageTemplateQuota($subscription->id) >= $templateQuota) {
                    continue;
                }

                $packageEntitlement = UserTemplateEntitlement::query()
                    ->where('user_id', $userId)
                    ->where('template_id', $template->id)
                    ->where('source', 'package')
                    ->where('source_id', $subscription->id)
                    ->lockForUpdate()
                    ->first();

                if (! $packageEntitlement) {
                    $packageEntitlement = UserTemplateEntitlement::query()->create([
                        'user_id' => $userId,
                        'template_id' => $template->id,
                        'source' => 'package',
                        'source_id' => $subscription->id,
                        'activated_at' => now(),
                        'expires_at' => $subscription->expires_at,
                        'usage_limit' => $template->usage_quota,
                        'used_count' => 0,
                    ]);
                }

                if ($packageEntitlement->used_count < $packageEntitlement->usage_limit) {
                    $packageEntitlement->increment('used_count');

                    return;
                }

                continue;
            }

            if ($entitlements->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'template' => 'Kuota penggunaan template ini telah habis. Beli template lagi atau pilih template lain.',
                ]);
            }

            throw ValidationException::withMessages([
                'template' => 'Template premium ini belum dapat digunakan. Beli template atau aktifkan paket yang mencakup template premium.',
            ]);
        });
    }

    private function hasAvailablePackageTemplateQuota(int $userId): bool
    {
        foreach ($this->activePackageSubscriptions($userId) as $subscription) {
            $templateQuota = $subscription->quota('template_quota');
            if ($templateQuota !== null && $this->usedPackageTemplateQuota($subscription->id) < $templateQuota) {
                return true;
            }
        }

        return false;
    }

    private function hasAvailableTemplateEntitlement(int $userId, Template $template): bool
    {
        return UserTemplateEntitlement::query()
            ->where('user_id', $userId)
            ->where('template_id', $template->id)
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->whereColumn('used_count', '<', 'usage_limit')
            ->exists();
    }

    private function hasUnclaimedLegacyTemplateAccess(int $userId, Template $template): bool
    {
        $legacyAccess = UserTemplateAccess::query()
            ->where('user_id', $userId)
            ->where('template_id', $template->id)
            ->where(fn ($query) => $query->whereNull('order_id')
                ->orWhereHas('order', fn ($order) => $order->where('status', 'paid')))
            ->first();

        return $legacyAccess !== null && ! UserTemplateEntitlement::query()
            ->where('user_id', $userId)
            ->where('template_id', $template->id)
            ->where('source', 'legacy_access')
            ->where('source_id', $legacyAccess->id)
            ->exists();
    }

    private function activePackageSubscriptions(int $userId, bool $lock = false): Collection
    {
        $query = UserPackageSubscription::query()
            ->active()
            ->with(['package', 'order.items'])
            ->where('user_id', $userId)
            ->orderByDesc('started_at');

        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->get();
    }

    private function usedPackageTemplateQuota(int $subscriptionId): int
    {
        return UserTemplateEntitlement::query()
            ->where('source', 'package')
            ->where('source_id', $subscriptionId)
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->count();
    }

    public function activatePaidOrder(Order $order): void
    {
        DB::transaction(function () use ($order) {
            $order = Order::query()->with('items')->lockForUpdate()->findOrFail($order->id);
            if ($order->status->value !== 'paid') {
                throw ValidationException::withMessages(['order' => 'Akses hanya dapat diberikan untuk pesanan yang telah dibayar.']);
            }

            foreach ($order->items as $item) {
                if ($item->product_type === 'package') {
                    $subscription = UserPackageSubscription::query()
                        ->where('order_id', $order->id)
                        ->lockForUpdate()
                        ->first();
                    if ($subscription?->status === 'active') {
                        continue;
                    }
                    if ($subscription && $subscription->status !== 'pending') {
                        throw ValidationException::withMessages([
                            'order' => 'Subscription pada pesanan ini tidak berada dalam status pending.',
                        ]);
                    }

                    User::query()->whereKey($order->user_id)->lockForUpdate()->firstOrFail();
                    $package = Package::query()->whereKey($item->package_id)->firstOrFail();
                    $snapshot = $item->product_snapshot ?? [];
                    $duration = (int) ($snapshot['duration_days'] ?? $package->duration_days);
                    if ($duration < 1) {
                        throw ValidationException::withMessages([
                            'order' => 'Paket pada pesanan tidak memiliki durasi subscription yang valid.',
                        ]);
                    }
                    $previous = UserPackageSubscription::query()
                        ->where('user_id', $order->user_id)
                        ->where('package_id', $package->id)
                        ->where('status', 'active')
                        ->whereNotNull('expires_at')
                        ->where('expires_at', '>', now())
                        ->orderByDesc('expires_at')
                        ->lockForUpdate()
                        ->first();
                    $otherActivePackage = UserPackageSubscription::query()
                        ->where('user_id', $order->user_id)
                        ->where('status', 'active')
                        ->where('package_id', '!=', $package->id)
                        ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
                        ->exists();
                    if ($otherActivePackage) {
                        throw ValidationException::withMessages([
                            'order' => 'Subscription paket lain masih aktif; pesanan ini tidak dapat mengaktifkan paket yang berbeda.',
                        ]);
                    }
                    $startedAt = $previous && $previous->expires_at->gt(now())
                        ? $previous->expires_at->copy()
                        : now();
                    $attributes = [
                        'user_id' => $order->user_id,
                        'package_id' => $package->id,
                        'renewed_from_id' => $previous?->id,
                        'started_at' => $startedAt,
                        'expires_at' => $startedAt->copy()->addDays($duration),
                        'status' => 'active',
                    ];
                    $expiresAt = $attributes['expires_at'];
                    if ($subscription) {
                        $subscription->update($attributes);
                    } else {
                        $subscription = UserPackageSubscription::query()->create($attributes + ['order_id' => $order->id]);
                    }
                    $renewedSubscriptionIds = UserPackageSubscription::query()
                        ->where('user_id', $order->user_id)
                        ->where('package_id', $package->id)
                        ->where('status', 'active')
                        ->whereNotNull('expires_at')
                        ->where('expires_at', '>', now())
                        ->pluck('id');
                    UserTemplateEntitlement::query()
                        ->where('user_id', $order->user_id)
                        ->where('source', 'package')
                        ->whereIn('source_id', $renewedSubscriptionIds)
                        ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
                        ->update(['expires_at' => $expiresAt]);

                    continue;
                }

                if (! $item->template_id) {
                    throw ValidationException::withMessages(['order' => 'Item pesanan tidak memiliki template yang valid.']);
                }

                UserTemplateAccess::query()->firstOrCreate(
                    [
                        'user_id' => $order->user_id,
                        'template_id' => $item->template_id,
                    ],
                    [
                        'order_id' => $order->id,
                        'activated_at' => now(),
                    ]
                );
                UserTemplateEntitlement::query()->firstOrCreate(
                    [
                        'user_id' => $order->user_id,
                        'template_id' => $item->template_id,
                        'source' => 'individual_purchase',
                        'source_id' => $order->id,
                    ],
                    [
                        'activated_at' => now(),
                        'usage_limit' => max(1, (int) ($item->product_snapshot['usage_quota'] ?? 1)),
                        'used_count' => 0,
                    ]
                );
            }
        });
    }

    public function assertGuestQuota(Invitation $invitation, int $additionalGuests): void
    {
        $subscription = UserPackageSubscription::query()
            ->active()
            ->with(['package', 'order.items'])
            ->where('user_id', $invitation->user_id)
            ->latest('started_at')
            ->first();
        if (! $subscription) {
            return;
        }

        $guestQuota = $subscription->quota('guest_quota');
        if ($guestQuota !== null && $invitation->guests()->count() + $additionalGuests > $guestQuota) {
            throw ValidationException::withMessages([
                'guest' => 'Kuota tamu paket aktif Anda untuk undangan ini telah habis.',
            ]);
        }
    }

    /**
     * Gallery quota of the owner's active package subscription.
     *
     * `null` means "no active subscription" or "unlimited quota" — both make the
     * gallery count unconstrained, which is the explicit semantics the Guided
     * Builder evaluator relies on (audit §14.2, D2).
     */
    public function activeGalleryQuota(Invitation $invitation): ?int
    {
        $subscription = UserPackageSubscription::query()
            ->active()
            ->with(['package', 'order.items'])
            ->where('user_id', $invitation->user_id)
            ->latest('started_at')
            ->first();

        return $subscription?->quota('gallery_quota');
    }

    public function assertGalleryQuota(Invitation $invitation, int $galleryCount): void
    {
        $galleryQuota = $this->activeGalleryQuota($invitation);
        if ($galleryQuota !== null && $galleryCount > $galleryQuota) {
            throw ValidationException::withMessages([
                'gallery' => 'Jumlah foto melebihi kuota galeri paket aktif Anda.',
            ]);
        }
    }
}
