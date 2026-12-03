<?php

namespace App\Models;

use App\Services\PublicCmsService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Template extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_id', 'name', 'slug', 'registry_key', 'event_type', 'description',
        'short_description', 'price', 'is_premium', 'is_featured', 'is_active',
        'is_popular', 'sort_order', 'usage_quota', 'thumbnail_path', 'preview_path',
        'source_type', 'publication_status', 'visual_config',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'usage_quota' => 'integer',
            'is_premium' => 'boolean',
            'is_featured' => 'boolean',
            'is_popular' => 'boolean',
            'is_active' => 'boolean',
            'visual_config' => 'array',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(TemplateCategory::class, 'category_id');
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(Invitation::class);
    }

    public function versions(): HasMany
    {
        return $this->hasMany(TemplateVersion::class)->orderByDesc('version');
    }

    public function currentVersion(): HasOne
    {
        return $this->hasOne(TemplateVersion::class)->latestOfMany('version');
    }

    protected static function booted(): void
    {
        static::saved(function () {
            PublicCmsService::forgetCache();
        });

        static::deleted(function () {
            PublicCmsService::forgetCache();
        });
    }
}
