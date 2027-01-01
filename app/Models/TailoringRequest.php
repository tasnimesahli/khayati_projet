<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TailoringRequest extends Model
{
    use HasFactory;
    protected $fillable = ['client_id','tailor_id','description','status','ai_image_path','responded_at'];
    protected function casts(): array { return ['responded_at' => 'datetime']; }
    public const STATUSES = ['pending','accepted','declined'];
    public function client(): BelongsTo { return $this->belongsTo(User::class, 'client_id'); }
    public function tailor(): BelongsTo { return $this->belongsTo(User::class, 'tailor_id'); }
    public function scopePending(Builder $q): Builder { return $q->where('status','pending'); }
}
