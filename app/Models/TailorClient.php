<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TailorClient extends Model
{
    use HasFactory;
    protected $fillable = ['tailor_id','linked_user_id','name','phone','email','city','address','gender','shoulders','chest','waist','hips','sleeves','neck','total_length','notes'];
    public function isManual(): bool { return $this->linked_user_id === null; }
    public function tailor(): BelongsTo { return $this->belongsTo(User::class, 'tailor_id'); }
    public function linkedUser(): BelongsTo { return $this->belongsTo(User::class, 'linked_user_id'); }
    public function orders(): HasMany { return $this->hasMany(Order::class, 'tailor_client_id'); }
    public const MEASUREMENT_FIELDS = ['shoulders','chest','waist','hips','sleeves','neck','total_length'];
    public function measurementsSnapshot(): string { return collect(self::MEASUREMENT_FIELDS)->filter(fn ($f) => filled($this->{$f}))->map(fn ($f) => ucfirst(str_replace('_',' ',$f)).': '.$this->{$f})->implode("\n"); }
}
