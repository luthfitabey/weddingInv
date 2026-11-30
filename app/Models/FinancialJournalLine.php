<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class FinancialJournalLine extends Model
{
    protected $fillable = ['financial_journal_id', 'financial_account_id', 'debit', 'credit'];

    protected function casts(): array
    {
        return ['debit' => 'integer', 'credit' => 'integer'];
    }

    protected static function booted(): void
    {
        $guardPostedJournal = static function (FinancialJournalLine $line): void {
            if ($line->journal()->whereIn('status', ['posted', 'reversed'])->exists()) {
                throw new LogicException('Lines on posted journals are immutable.');
            }
        };
        static::creating($guardPostedJournal);
        static::updating($guardPostedJournal);
        static::deleting($guardPostedJournal);
    }

    public function journal(): BelongsTo
    {
        return $this->belongsTo(FinancialJournal::class, 'financial_journal_id');
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(FinancialAccount::class, 'financial_account_id');
    }
}
