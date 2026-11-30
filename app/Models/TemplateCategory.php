<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TemplateCategory extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'slug', 'is_active', 'sort_order'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function templates(): HasMany
    {
        return $this->hasMany(Template::class, 'category_id');
    }

    protected static function booted(): void
    {
        static::saved(fn () => \App\Services\PublicCmsService::forgetCache());
        static::deleted(fn () => \App\Services\PublicCmsService::forgetCache());
    }
}
