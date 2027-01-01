<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class TailoringRequest extends Model
{
    use HasFactory;
    public const STATUSES = ['pending', 'accepted', 'declined', 'cancelled'];
    public const GARMENT_TYPES = ['Caftan', 'Takchita', 'Djellaba', 'Costume', 'Retouches', 'Autre'];
    public const MEASUREMENT_FIELDS = ['shoulders', 'chest', 'waist', 'hips', 'sleeve', 'neck', 'length'];

    protected $fillable = ['client_id', 'tailor_id', 'first_name', 'last_name', 'city', 'phone',
        'desired_date', 'garment_type', 'description', 'inspiration_photo_path', 'measurements',
        'status', 'ai_image_path', 'modified_at', 'cancelled_at', 'responded_at'];

    protected function casts(): array
    {
        return ['responded_at' => 'datetime', 'modified_at' => 'datetime',
            'cancelled_at' => 'datetime', 'desired_date' => 'date', 'measurements' => 'array'];
    }

    public function client(): BelongsTo { return $this->belongsTo(User::class, 'client_id'); }
    public function tailor(): BelongsTo { return $this->belongsTo(User::class, 'tailor_id'); }
    public function order(): HasOne { return $this->hasOne(Order::class, 'tailoring_request_id'); }
    public function scopePending(Builder $q): Builder { return $q->where('status', 'pending'); }
    public function isPending(): bool { return $this->status === 'pending'; }
    public function clientFullName(): string
    {
        return trim(($this->first_name ?? '').' '.($this->last_name ?? '')) ?: ($this->client?->name ?? '');
    }
    public function inspirationPhotoUrl(): ?string
    {
        return $this->inspiration_photo_path ? asset('storage/'.$this->inspiration_photo_path) : null;
    }
    /** Human-readable frozen measurement snapshot for the created order. */
    public function measurementsSnapshotText(): ?string
    {
        $m = $this->measurements ?? [];
        $lines = collect(self::MEASUREMENT_FIELDS)
            ->filter(fn ($f) => isset($m[$f]) && $m[$f] !== '' && $m[$f] !== null)
            ->map(fn ($f) => __('marketplace.measure_'.$f).': '.$m[$f].' cm');
        if (! empty($m['notes'])) { $lines->push(__('marketplace.measure_notes').': '.$m['notes']); }
        return $lines->isEmpty() ? null : $lines->implode("\n");
    }
}
