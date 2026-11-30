<?php

namespace App\Models;

use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Payment extends Model
{
    protected $fillable = [
        'order_id', 'method', 'status', 'gateway_payment_type',
        'gateway_transaction_id', 'snap_token', 'snap_redirect_url',
        'proof_path', 'rejection_reason', 'verified_at', 'verified_by',
    ];

    protected $hidden = ['snap_token'];

    protected function casts(): array
    {
        return ['status' => PaymentStatus::class, 'verified_at' => 'datetime'];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(PaymentLog::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
