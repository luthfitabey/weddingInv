<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Voucher extends Model
{
    use HasFactory;

    protected $fillable = [
        'code', 'type', 'value', 'minimum_order', 'quota', 'used_count',
        'starts_at', 'expires_at', 'is_active', 'maximum_discount',
        'per_user_limit', 'eligible_template_ids', 'eligible_category_ids',
    ];

    protected function casts(): array
    {
        return [
            'value' => 'integer',
            'minimum_order' => 'integer',
            'quota' => 'integer',
            'used_count' => 'integer',
            'maximum_discount' => 'integer',
            'per_user_limit' => 'integer',
            'eligible_template_ids' => 'array',
            'eligible_category_ids' => 'array',
            'starts_at' => 'datetime',
            'expires_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function redemptions(): HasMany
    {
        return $this->hasMany(VoucherRedemption::class);
    }
}
