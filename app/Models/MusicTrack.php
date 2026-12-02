<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MusicTrack extends Model
{
    /** @use HasFactory<\Database\Factories\MusicTrackFactory> */
    use HasFactory;

    protected $fillable = [
        'title', 'artist', 'category', 'audio_path', 'cover_path',
        'duration_seconds', 'description', 'license_name', 'license_url',
        'rights_confirmed', 'is_active', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'duration_seconds' => 'integer',
            'rights_confirmed' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function invitationMusics(): HasMany
    {
        return $this->hasMany(InvitationMusic::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
