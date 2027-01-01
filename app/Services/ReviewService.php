<?php
namespace App\Services;
use App\Models\Review;
use App\Models\User;
use App\Notifications\ReviewReceived;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
class ReviewService
{
    /**
     * One new review per client per tailor. A second submission is prevented
     * (review edit/delete is an excluded optional feature in v1); legacy
     * duplicate rows already in the database are preserved untouched.
     */
    public function create(User $client, User $tailor, int $stars, ?string $comment): Review
    {
        if (! $client->isClient() || ! $tailor->isTailor() || $client->id === $tailor->id) {
            throw ValidationException::withMessages(['stars' => __('marketplace.review_not_allowed')]);
        }
        return DB::transaction(function () use ($client, $tailor, $stars, $comment) {
            $exists = Review::where('client_id', $client->id)->where('tailor_id', $tailor->id)
                ->lockForUpdate()->exists();
            if ($exists) {
                throw ValidationException::withMessages(['stars' => __('marketplace.review_duplicate')]);
            }
            $review = Review::create([
                'client_id' => $client->id,
                'tailor_id' => $tailor->id,
                'stars' => $stars,
                'comment' => $comment ? trim($comment) : null,
            ]);
            $this->refreshRatingCache($tailor);
            $tailor->notify(new ReviewReceived(
                params: ['client_name' => $client->name, 'stars' => $stars],
                related: ['type' => 'review', 'id' => $review->id],
                actionRoute: 'tailors.show',
                actionParams: ['slug' => $tailor->tailorProfile->slug],
                actorId: $client->id,
            ));
            return $review;
        });
    }

    public function refreshRatingCache(User $tailor): void
    {
        $stats = Review::where('tailor_id', $tailor->id)
            ->selectRaw('COUNT(*) as total, COALESCE(AVG(stars), 0) as average')->first();
        $tailor->tailorProfile?->update([
            'reviews_count' => (int) $stats->total,
            'average_rating' => round((float) $stats->average, 2),
        ]);
    }
}
