<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Package;
use App\Models\Template;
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
        if ($this->hasTemplateAccess($userId, $template)) {
            return true;
        }

        if (! $template->is_premium || (int) $template->price === 0) {
            return true;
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

            if ($this->hasTemplateAccess($userId, $template)) {
                return;
            }

            if (! $template->is_premium || (int) $template->price === 0) {
                UserTemplateEntitlement::query()->firstOrCreate(
                    [
                        'user_id' => $userId,
                        'template_id' => $template->id,
                        'source' => 'free',
                        'source_id' => $template->id,
                    ],
                    ['activated_at' => now()]
                );

                return;
            }

            $subscriptions = $this->activePackageSubscriptions($userId, true);
            foreach ($subscriptions as $subscription) {
                if ($this->usedPackageTemplateQuota($subscription->id) >= (int) $subscription->package->template_quota) {
                    continue;
                }
                UserTemplateEntitlement::query()->firstOrCreate(
                    [
                        'user_id' => $userId,
                        'template_id' => $template->id,
                        'source' => 'package',
                        'source_id' => $subscription->id,
                    ],
                    [
                        'activated_at' => now(),
                        'expires_at' => $subscription->expires_at,
                    ]
                );

                return;
            }

            throw ValidationException::withMessages([
                'template' => 'Template premium ini belum dapat digunakan. Beli template atau aktifkan paket yang mencakup template premium.',
            ]);
        });
    }

    private function hasAvailablePackageTemplateQuota(int $userId): bool
    {
        foreach ($this->activePackageSubscriptions($userId) as $subscription) {
            if ($this->usedPackageTemplateQuota($subscription->id) < (int) $subscription->package->template_quota) {
                return true;
            }
        }

        return false;
    }

    private function activePackageSubscriptions(int $userId, bool $lock = false): Collection
    {
        $query = UserPackageSubscription::query()
            ->active()
            ->with('package')
            ->where('user_id', $userId)
            ->whereHas('package', fn ($package) => $package->where('template_quota', '>', 0))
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
                    $package = Package::query()->whereKey($item->package_id)->firstOrFail();
                    $snapshot = $item->product_snapshot ?? [];
                    $duration = $snapshot['duration_days'] ?? null;
                    $startedAt = now();
                    UserPackageSubscription::query()->firstOrCreate(
                        ['order_id' => $order->id],
                        [
                            'user_id' => $order->user_id,
                            'package_id' => $package->id,
                            'started_at' => $startedAt,
                            'expires_at' => $duration ? $startedAt->copy()->addDays((int) $duration) : null,
                        ]
                    );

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
                    ['activated_at' => now()]
                );
            }
        });
    }
}
