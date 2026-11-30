<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class InvitationMusic extends Model
{
    protected $table = 'invitation_musics';

    protected $fillable = ['invitation_id','title','path','autoplay'];
    protected function casts(): array { return ['autoplay'=>'boolean']; }
    public function invitation(): BelongsTo { return $this->belongsTo(Invitation::class); }
}
