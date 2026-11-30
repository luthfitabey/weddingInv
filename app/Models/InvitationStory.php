<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class InvitationStory extends Model
{
    protected $fillable = ['invitation_id','title','date_label','body','image_path','sort_order'];
    public function invitation(): BelongsTo { return $this->belongsTo(Invitation::class); }
}
