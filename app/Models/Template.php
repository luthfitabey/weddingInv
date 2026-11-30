<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Template extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_id', 'name', 'slug', 'registry_key', 'event_type', 'description',
        'short_description', 'price', 'is_premium', 'is_featured', 'is_active',
        'sort_order', 'thumbnail_path', 'preview_path',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'is_premium' => 'boolean',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(TemplateCategory::class, 'category_id');
    }

    protected static function booted(): void
    {
        static::saved(function () {
            \App\Services\PublicCmsService::forgetCache();
        });

        static::deleted(function () {
            \App\Services\PublicCmsService::forgetCache();
        });
    }
}
