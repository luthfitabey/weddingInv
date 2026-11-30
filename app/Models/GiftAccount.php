<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class GiftAccount extends Model
{
    protected $fillable = ['invitation_id','type','provider_name','account_number','account_name','qris_path'];
    public function invitation(): BelongsTo { return $this->belongsTo(Invitation::class); }
}
