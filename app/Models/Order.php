<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use InvalidArgumentException;

class Order extends Model
{
    use HasFactory;

    public const STATUSES = ['pending', 'in_progress', 'completed', 'delivered'];

    // balance is a database-generated column and is never mass-assigned.
    protected $fillable = [
        'tailor_id', 'tailor_client_id', 'tailoring_request_id', 'order_code', 'tracking_code', 'clothing_type',
        'description', 'measurements_snapshot', 'status', 'client_comment', 'price',
        'advance_payment', 'currency', 'delivery_date', 'desired_date', 'client_city',
        'client_phone', 'inspiration_photo_path', 'delivered_at',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'advance_payment' => 'decimal:2',
            'balance' => 'decimal:2',
            'delivery_date' => 'date',
            'desired_date' => 'date',
            'delivered_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Order $order) {
            if (! in_array($order->status, self::STATUSES, true)) {
                throw new InvalidArgumentException('Invalid order status.');
            }
            if ($order->price < 0 || $order->advance_payment < 0 || $order->advance_payment > $order->price) {
                throw new InvalidArgumentException('Advance payment must be between 0 and the price.');
            }
            if ($order->status === 'delivered' && ! $order->delivered_at) {
                $order->delivered_at = now();
            }
            if ($order->status !== 'delivered') {
                $order->delivered_at = null;
            }
        });
    }

    public function tailoringRequest(): BelongsTo { return $this->belongsTo(TailoringRequest::class, 'tailoring_request_id'); }
    public function modificationRequests(): HasMany { return $this->hasMany(OrderModificationRequest::class)->latest(); }
    public function isInProgress(): bool { return in_array($this->status, ['pending', 'in_progress', 'completed'], true); }
    public function tailor(): BelongsTo { return $this->belongsTo(User::class, 'tailor_id'); }
    public function tailorClient(): BelongsTo { return $this->belongsTo(TailorClient::class, 'tailor_client_id'); }
    public function statusHistory(): HasMany { return $this->hasMany(OrderStatusHistory::class)->orderBy('created_at'); }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', ['pending', 'in_progress']);
    }
}
