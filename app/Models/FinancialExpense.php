<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FinancialExpense extends Model
{
    protected $fillable = [
        'expense_number', 'category', 'amount', 'expense_date', 'description', 'receipt_path',
        'status', 'created_by', 'approved_by', 'approved_at', 'financial_journal_id', 'decision_note',
    ];

    protected function casts(): array
    {
        return ['amount' => 'integer', 'expense_date' => 'date', 'approved_at' => 'datetime'];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function journal(): BelongsTo
    {
        return $this->belongsTo(FinancialJournal::class, 'financial_journal_id');
    }
}
