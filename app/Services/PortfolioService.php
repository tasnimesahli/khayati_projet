<?php
namespace App\Services;
use App\Models\PortfolioItem;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use App\Support\PublicUploads;
class PortfolioService
{
    public function create(User $tailor, UploadedFile $image, array $data): PortfolioItem
    {
        $path = $image->store('portfolio/'.$tailor->id, 'public');
        return PortfolioItem::create([
            'tailor_id' => $tailor->id,
            'image_path' => $path,
            'title' => $data['title'] ?? null,
            'caption' => $data['caption'] ?? null,
            'description' => $data['description'] ?? null,
            'sort_order' => $data['sort_order'] ?? ((int) $tailor->portfolioItems()->max('sort_order') + 1),
        ]);
    }

    public function update(PortfolioItem $item, array $data, ?UploadedFile $image = null): PortfolioItem
    {
        if ($image) {
            $this->deleteLocalFile($item);
            $data['image_path'] = $image->store('portfolio/'.$item->tailor_id, 'public');
        }
        $item->update(collect($data)->only(['image_path','title','caption','description','sort_order'])->all());
        return $item->fresh();
    }

    public function delete(PortfolioItem $item): void
    {
        $this->deleteLocalFile($item);
        $item->delete();
    }

    private function deleteLocalFile(PortfolioItem $item): void
    {
        // Only uploads this app stored under portfolio/ are unlinked;
        // external URLs, bundled assets and traversal paths are kept.
        PublicUploads::deleteIfOwned($item->image_path);
    }
}
