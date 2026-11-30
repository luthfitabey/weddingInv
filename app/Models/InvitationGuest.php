<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class InvitationGuest extends Model
{
    protected $fillable = [
        'name',
        'whatsapp',
        'email',
        'category',
        'group_name',
        'address',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'delivered_at' => 'datetime',
            'rsvp_submitted_at' => 'datetime',
            'last_visited_at' => 'datetime',
            'checked_in_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $guest): void {
            $guest->token ??= Str::random(64);
        });
    }

    public function invitation(): BelongsTo
    {
        return $this->belongsTo(Invitation::class);
    }

    public function wishes(): HasMany
    {
        return $this->hasMany(InvitationWish::class, 'guest_id');
    }

    public function personalUrl(): string
    {
        return route('invitation.public', [
            'slug' => $this->invitation->slug,
            'guest' => $this->token,
        ]);
    }
}
