<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Page extends Model
{
    public const LEGAL_DRAFT_PLACEHOLDER = 'Draf belum tersedia. Naskah ini bukan kebijakan resmi dan harus ditinjau sebelum publikasi.';

    protected $fillable = ['title', 'slug', 'excerpt', 'content', 'meta_title', 'meta_description', 'is_published'];

    protected function casts(): array
    {
        return ['is_published' => 'boolean'];
    }
}
