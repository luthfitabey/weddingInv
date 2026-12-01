<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Package extends Model
{
    use HasFactory;

    protected $appends = ['current_price'];

    protected $fillable = [
        'name', 'slug', 'description', 'price', 'invitation_quota', 'guest_quota',
        'gallery_quota', 'is_featured', 'is_active', 'sort_order',
        'duration_days', 'template_quota', 'promotional_price',
        'promotion_starts_at', 'promotion_ends_at',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
            'duration_days' => 'integer',
            'template_quota' => 'integer',
            'promotional_price' => 'integer',
            'promotion_starts_at' => 'datetime',
            'promotion_ends_at' => 'datetime',
        ];
    }

    public function features(): HasMany
    {
        return $this->hasMany(PackageFeature::class)->orderBy('sort_order');
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(UserPackageSubscription::class);
    }

    protected function currentPrice(): Attribute
    {
        return Attribute::get(function (): int {
            $now = now();
            $starts = $this->promotion_starts_at;
            $ends = $this->promotion_ends_at;
            $promotionIsActive = $this->promotional_price !== null
                && (! $starts || $starts->lte($now))
                && (! $ends || $ends->gte($now));

            return $promotionIsActive ? (int) $this->promotional_price : (int) $this->price;
        });
    }
}
