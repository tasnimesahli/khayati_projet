<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Measurement extends Model
{
    use HasFactory;
    protected $table = 'measurements';
    protected $fillable = ['client_id','chest','waist','hips','shoulders','sleeve','neck','length','notes'];
    protected function casts(): array { return ['chest' => 'decimal:2', 'waist' => 'decimal:2', 'hips' => 'decimal:2', 'shoulders' => 'decimal:2', 'sleeve' => 'decimal:2', 'neck' => 'decimal:2', 'length' => 'decimal:2']; }
    public function client(): BelongsTo { return $this->belongsTo(User::class, 'client_id'); }
    public const FIELDS = ['chest','waist','hips','shoulders','sleeve','neck','length'];
}
