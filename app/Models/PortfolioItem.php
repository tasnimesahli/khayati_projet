<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class PortfolioItem extends Model
{
    use HasFactory;

    public const MAX_PHOTOS = 10;

    protected $fillable = ['tailor_id','image_path','title','caption','description','sort_order'];
    protected function casts(): array { return ['sort_order' => 'integer']; }
    public function tailor(): BelongsTo { return $this->belongsTo(User::class, 'tailor_id'); }

    /** All photos of the post, cover first. */
    public function images(): HasMany
    {
        return $this->hasMany(PortfolioItemImage::class)->orderBy('sort_order')->orderBy('id');
    }

    /** Photo URLs in display order; falls back to the cover column. */
    public function photos(): Collection
    {
        $images = $this->relationLoaded('images') ? $this->images : $this->images()->get();
        if ($images->isEmpty()) {
            return collect($this->image_path ? [$this->imageUrl()] : []);
        }
        return $images->map(fn (PortfolioItemImage $image) => $image->imageUrl())->values();
    }

    public function imageUrl(): string
    {
        return self::pathUrl($this->image_path);
    }

    public static function pathUrl(?string $path): string
    {
        $path = (string) $path;
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }
        // Bundled brand assets live in public/; uploads live on the public disk.
        return str_starts_with($path, 'images/')
            ? asset($path)
            : asset('storage/'.$path);
    }
}
