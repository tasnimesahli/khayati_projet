<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use InvalidArgumentException;

class Review extends Model
{
    use HasFactory;
    protected $fillable = ['client_id', 'tailor_id', 'order_id', 'stars', 'comment', 'is_verified'];
    protected function casts(): array { return ['stars' => 'integer', 'is_verified' => 'boolean']; }

    protected static function booted(): void
    {
        static::saving(function (Review $review) {
            if ($review->stars < 1 || $review->stars > 5) {
                throw new InvalidArgumentException('Stars must be between 1 and 5.');
            }
        });
    }

    public function order(): BelongsTo { return $this->belongsTo(Order::class); }
    public function client(): BelongsTo { return $this->belongsTo(User::class, 'client_id'); }
    public function tailor(): BelongsTo { return $this->belongsTo(User::class, 'tailor_id'); }
}
