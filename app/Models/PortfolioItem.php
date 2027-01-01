<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PortfolioItem extends Model
{
    use HasFactory;
    protected $fillable = ['tailor_id','image_path','title','caption','description','sort_order'];
    protected function casts(): array { return ['sort_order' => 'integer']; }
    public function tailor(): BelongsTo { return $this->belongsTo(User::class, 'tailor_id'); }
    public function imageUrl(): string { return str_starts_with($this->image_path, 'http://') || str_starts_with($this->image_path, 'https://') ? $this->image_path : asset('storage/'.$this->image_path); }
}
