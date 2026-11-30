<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Portfolio extends Model
{
    protected $fillable = ['title','event_type','image_path','url','is_active','sort_order'];
    protected function casts(): array { return ['is_active'=>'boolean']; }
}
