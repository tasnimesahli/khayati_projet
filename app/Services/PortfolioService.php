<?php
namespace App\Services;
use App\Models\PortfolioItem;
use App\Models\User;
use App\Support\PublicUploads;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class PortfolioService
{
    /** @param  list<UploadedFile>  $photos  1 to 10 photos, first is the cover. */
    public function create(User $tailor, array $photos, array $data): PortfolioItem
    {
        return DB::transaction(function () use ($tailor, $photos, $data) {
            $paths = collect($photos)
                ->map(fn (UploadedFile $photo) => $photo->store('portfolio/'.$tailor->id, 'public'))
                ->all();
            $item = PortfolioItem::create([
                'tailor_id' => $tailor->id,
                'image_path' => $paths[0],
                'title' => $data['title'] ?? null,
                'caption' => $data['caption'] ?? null,
                'description' => $data['description'] ?? null,
                'sort_order' => $data['sort_order'] ?? ((int) $tailor->portfolioItems()->max('sort_order') + 1),
            ]);
            foreach ($paths as $index => $path) {
                $item->images()->create(['image_path' => $path, 'sort_order' => $index]);
            }
            return $item->load('images');
        });
    }

    /**
     * @param  list<UploadedFile>  $newPhotos  appended after the kept photos
     * @param  list<int>  $removeImageIds  existing photo ids to remove
     */
    public function update(PortfolioItem $item, array $data, array $newPhotos = [], array $removeImageIds = [], ?UploadedFile $legacyImage = null): PortfolioItem
    {
        $filesToDelete = [];
        $item = DB::transaction(function () use ($item, $data, $newPhotos, $removeImageIds, $legacyImage, &$filesToDelete) {
            $this->ensureImageRows($item);

            // Legacy single-image field replaces the cover photo.
            if ($legacyImage && ! $newPhotos && ! $removeImageIds) {
                $cover = $item->images()->first();
                $path = $legacyImage->store('portfolio/'.$item->tailor_id, 'public');
                if ($cover) {
                    $filesToDelete[] = $cover->image_path;
                    $cover->update(['image_path' => $path]);
                } else {
                    $item->images()->create(['image_path' => $path, 'sort_order' => 0]);
                }
            }

            if ($removeImageIds) {
                $removed = $item->images()->whereIn('id', $removeImageIds)->get();
                $filesToDelete = array_merge($filesToDelete, $removed->pluck('image_path')->all());
                $item->images()->whereIn('id', $removed->pluck('id'))->delete();
            }

            $nextOrder = (int) ($item->images()->max('sort_order') ?? -1) + 1;
            foreach ($newPhotos as $photo) {
                $item->images()->create([
                    'image_path' => $photo->store('portfolio/'.$item->tailor_id, 'public'),
                    'sort_order' => $nextOrder++,
                ]);
            }

            // Renumber and keep the cover column synced to the first photo.
            $images = $item->images()->get();
            foreach ($images as $index => $image) {
                if ($image->sort_order !== $index) {
                    $image->update(['sort_order' => $index]);
                }
            }
            $data['image_path'] = $images->first()?->image_path ?? $item->image_path;
            $item->update(collect($data)->only(['image_path','title','caption','description','sort_order'])->all());
            return $item->fresh()->load('images');
        });
        foreach ($filesToDelete as $path) {
            PublicUploads::deleteIfOwned($path);
        }
        return $item;
    }

    public function delete(PortfolioItem $item): void
    {
        $paths = $item->images()->pluck('image_path')->push($item->image_path)->unique();
        $item->delete(); // image rows cascade
        foreach ($paths as $path) {
            PublicUploads::deleteIfOwned($path);
        }
    }

    /** Posts created before multi-photo support get their cover row. */
    private function ensureImageRows(PortfolioItem $item): void
    {
        if ($item->image_path && ! $item->images()->exists()) {
            $item->images()->create(['image_path' => $item->image_path, 'sort_order' => 0]);
        }
    }
}
