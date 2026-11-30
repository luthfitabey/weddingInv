<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FinancialAccount extends Model
{
    protected $fillable = ['code', 'name', 'type', 'is_active'];

    public function lines(): HasMany
    {
        return $this->hasMany(FinancialJournalLine::class);
    }
}
