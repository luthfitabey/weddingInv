<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class InvitationEvent extends Model
{
    protected $fillable = ['invitation_id','type','name','starts_at','venue_name','address','maps_url','sort_order'];
    protected function casts(): array { return ['starts_at'=>'datetime']; }
    public function invitation(): BelongsTo { return $this->belongsTo(Invitation::class); }
}
