<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FinancialReconciliationRun extends Model
{
    protected $fillable = [
        'period_start', 'period_end', 'status', 'matched_count', 'exception_count',
        'checked_by', 'checked_at', 'notes',
    ];

    protected function casts(): array
    {
        return ['period_start' => 'date', 'period_end' => 'date', 'checked_at' => 'datetime'];
    }

    public function items(): HasMany
    {
        return $this->hasMany(FinancialReconciliationItem::class, 'run_id');
    }
}
