<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderModificationRequest extends Model
{
    use HasFactory;
    public const STATUSES = ['pending', 'accepted', 'declined'];
    protected $fillable = ['order_id', 'client_id', 'message', 'requested_date', 'status', 'responded_at'];
    protected function casts(): array
    {
        return ['requested_date' => 'date', 'responded_at' => 'datetime'];
    }
    public function order(): BelongsTo { return $this->belongsTo(Order::class); }
    public function client(): BelongsTo { return $this->belongsTo(User::class, 'client_id'); }
    public function isPending(): bool { return $this->status === 'pending'; }
}
