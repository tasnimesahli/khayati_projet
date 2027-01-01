<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TailorProfile extends Model
{
    use HasFactory;
    protected $fillable = ['user_id','slug','shop_name','city','specialty','bio','average_rating','reviews_count'];
    protected function casts(): array { return ['average_rating' => 'decimal:2', 'reviews_count' => 'integer']; }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}
