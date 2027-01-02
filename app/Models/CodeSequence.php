<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CodeSequence extends Model
{
    use HasFactory;
    protected $fillable = ['sequence_key','next_value'];
    protected function casts(): array { return ['next_value' => 'integer']; }
    
}
