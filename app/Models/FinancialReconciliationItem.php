<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FinancialReconciliationItem extends Model
{
    protected $fillable = [
        'run_id', 'source_key', 'source_type', 'source_id', 'reference', 'expected_amount',
        'actual_amount', 'difference', 'status', 'note', 'reviewed_by', 'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'expected_amount' => 'integer',
            'actual_amount' => 'integer',
            'difference' => 'integer',
            'reviewed_at' => 'datetime',
        ];
    }

    public function run(): BelongsTo
    {
        return $this->belongsTo(FinancialReconciliationRun::class, 'run_id');
    }
}
