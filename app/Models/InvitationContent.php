<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvitationContent extends Model
{
    protected $fillable = ['invitation_id', 'tab', 'data'];

    protected function casts(): array
    {
        return ['data' => 'array'];
    }

    public function invitation(): BelongsTo
    {
        return $this->belongsTo(Invitation::class);
    }
}
