<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Testimonial extends Model
{
    protected $fillable = ['name','role','quote','photo_path','is_active','sort_order'];
    protected function casts(): array { return ['is_active'=>'boolean']; }
}
