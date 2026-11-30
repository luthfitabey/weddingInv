<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

class FinancialJournal extends Model
{
    protected $fillable = [
        'journal_number', 'transaction_date', 'description', 'reference_type', 'reference_id',
        'status', 'idempotency_key', 'created_by', 'posted_at', 'reversal_of_id',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'transaction_date' => 'date',
            'posted_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (FinancialJournal $journal): void {
            if ($journal->status === 'posted') {
                throw new LogicException('Create journals as drafts and post them through the ledger service.');
            }
        });

        static::updating(function (FinancialJournal $journal): void {
            if ($journal->getOriginal('status') === 'posted' && $journal->getDirty() !== ['status' => 'reversed']) {
                throw new LogicException('Posted journals are immutable; create a reversal instead.');
            }
            if ($journal->getOriginal('status') === 'posted' && $journal->status === 'reversed'
                && ! $journal->reversal()->where('status', 'posted')->exists()) {
                throw new LogicException('A posted journal can only be marked reversed after its reversal is posted.');
            }
        });

        static::deleting(function (FinancialJournal $journal): void {
            if (in_array($journal->status, ['posted', 'reversed'], true)) {
                throw new LogicException('Posted journals cannot be deleted.');
            }
        });
    }

    public function lines(): HasMany
    {
        return $this->hasMany(FinancialJournalLine::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reversalOf(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reversal_of_id');
    }

    public function reversal(): HasMany
    {
        return $this->hasMany(self::class, 'reversal_of_id');
    }
}
