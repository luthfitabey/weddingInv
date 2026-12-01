<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use InvalidArgumentException;

class UserPackageSubscription extends Model
{
    protected $fillable = [
        'user_id', 'package_id', 'order_id', 'renewed_from_id',
        'started_at', 'expires_at', 'status',
    ];

    protected function casts(): array
    {
        return ['started_at' => 'datetime', 'expires_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function renewedFrom(): BelongsTo
    {
        return $this->belongsTo(self::class, 'renewed_from_id');
    }

    public function renewals(): HasMany
    {
        return $this->hasMany(self::class, 'renewed_from_id');
    }

    public function packageNameSnapshot(): string
    {
        return $this->packageOrderItem()?->name ?? $this->package?->name ?? 'Paket';
    }

    /**
     * @return array<int, array{name: string, is_included: bool}>
     */
    public function featuresSnapshot(): array
    {
        $snapshot = $this->packageOrderItem()?->product_snapshot ?? [];
        if (array_key_exists('features', $snapshot)) {
            return $snapshot['features'];
        }

        return $this->package?->features
            ->map(fn (PackageFeature $feature): array => [
                'name' => $feature->name,
                'is_included' => $feature->is_included,
            ])
            ->all() ?? [];
    }

    public function quota(string $name): ?int
    {
        if (! in_array($name, ['invitation_quota', 'guest_quota', 'gallery_quota', 'template_quota'], true)) {
            throw new InvalidArgumentException('Unsupported package quota.');
        }

        $snapshot = $this->packageOrderItem()?->product_snapshot ?? [];
        if (array_key_exists($name, $snapshot)) {
            return $snapshot[$name] === null ? null : (int) $snapshot[$name];
        }

        $value = $this->package?->{$name};

        return $value === null ? null : (int) $value;
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query
            ->where('status', 'active')
            ->where('started_at', '<=', now())
            ->where(fn (Builder $active) => $active
                ->whereNull('expires_at')
                ->orWhere('expires_at', '>', now()));
    }

    private function packageOrderItem(): ?OrderItem
    {
        return $this->order?->items->firstWhere('product_type', 'package');
    }
}
