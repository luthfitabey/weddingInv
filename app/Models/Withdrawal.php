<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Withdrawal extends Model
{
    protected $hidden = ['bank_account_number'];

    protected $fillable = [
        'withdrawal_number', 'requester_id', 'amount', 'bank_name', 'account_name',
        'bank_account_number', 'status', 'request_note', 'approval_note', 'proof_path',
        'approved_by', 'approved_at', 'processed_by', 'paid_at', 'financial_journal_id',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'bank_account_number' => 'encrypted',
            'approved_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    public function getMaskedAccountNumberAttribute(): string
    {
        $number = (string) $this->bank_account_number;

        return str_repeat('*', max(0, strlen($number) - 4)).substr($number, -4);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    public function journal(): BelongsTo
    {
        return $this->belongsTo(FinancialJournal::class, 'financial_journal_id');
    }

    public function history(): HasMany
    {
        return $this->hasMany(WithdrawalStatusHistory::class)->latest();
    }
}
