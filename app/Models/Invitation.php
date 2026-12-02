<?php

namespace App\Models;

use App\Enums\InvitationStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invitation extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'template_id', 'title', 'slug', 'event_type',
        'status', 'guest_name', 'published_at', 'template_version_id',
    ];

    protected function casts(): array
    {
        return [
            'status' => InvitationStatus::class,
            'published_at' => 'datetime',
            'rsvp_enabled' => 'boolean',
            'rsvp_maybe_enabled' => 'boolean',
            'wishes_enabled' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(Template::class);
    }

    public function templateVersion(): BelongsTo
    {
        return $this->belongsTo(TemplateVersion::class);
    }

    public function contents(): HasMany
    {
        return $this->hasMany(InvitationContent::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(InvitationEvent::class)->orderBy('sort_order');
    }

    public function stories(): HasMany
    {
        return $this->hasMany(InvitationStory::class)->orderBy('sort_order');
    }

    public function galleries(): HasMany
    {
        return $this->hasMany(InvitationGallery::class)->orderBy('sort_order');
    }

    public function music(): HasMany
    {
        return $this->hasMany(InvitationMusic::class);
    }

    public function giftAccounts(): HasMany
    {
        return $this->hasMany(GiftAccount::class);
    }

    public function guests(): HasMany
    {
        return $this->hasMany(InvitationGuest::class);
    }

    public function wishes(): HasMany
    {
        return $this->hasMany(InvitationWish::class);
    }
}
