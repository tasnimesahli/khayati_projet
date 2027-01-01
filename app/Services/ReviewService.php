<?php
namespace App\Services;
use App\Models\Order;
use App\Models\Review;
use App\Models\User;
use App\Notifications\ReviewReceived;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReviewService
{
    /**
     * Verified reviews: only a client with a delivered order from this
     * tailor may review; one review per client/tailor, editable on
     * resubmission. Legacy duplicate rows are preserved untouched.
     */
    public function createOrUpdate(User $client, User $tailor, int $stars, ?string $comment): Review
    {
        if (! $client->isClient() || ! $tailor->isTailor() || $client->id === $tailor->id) {
            throw ValidationException::withMessages(['stars' => __('marketplace.review_not_allowed')]);
        }
        return DB::transaction(function () use ($client, $tailor, $stars, $comment) {
            $deliveredOrder = $this->deliveredOrder($client, $tailor);
            if (! $deliveredOrder) {
                throw ValidationException::withMessages(['stars' => __('marketplace.review_requires_delivered')]);
            }
            $review = Review::where('client_id', $client->id)->where('tailor_id', $tailor->id)
                ->lockForUpdate()->latest()->first();
            $isNew = ! $review;
            if ($review) {
                $review->update([
                    'stars' => $stars,
                    'comment' => $comment ? trim($comment) : null,
                    'order_id' => $deliveredOrder->id,
                    'is_verified' => true,
                ]);
            } else {
                $review = Review::create([
                    'client_id' => $client->id,
                    'tailor_id' => $tailor->id,
                    'order_id' => $deliveredOrder->id,
                    'stars' => $stars,
                    'comment' => $comment ? trim($comment) : null,
                    'is_verified' => true,
                ]);
            }
            $this->refreshRatingCache($tailor);
            if ($isNew) {
                $tailor->notify(new ReviewReceived(
                    params: ['client_name' => $client->name, 'stars' => $stars],
                    related: ['type' => 'review', 'id' => $review->id],
                    actionRoute: 'tailors.show',
                    actionParams: ['slug' => $tailor->tailorProfile->slug],
                    actorId: $client->id,
                ));
            }
            return $review->fresh();
        });
    }

    /** Backwards-compatible alias. */
    public function create(User $client, User $tailor, int $stars, ?string $comment): Review
    {
        return $this->createOrUpdate($client, $tailor, $stars, $comment);
    }

    public function deliveredOrder(User $client, User $tailor): ?Order
    {
        return Order::where('tailor_id', $tailor->id)
            ->where('status', 'delivered')
            ->whereHas('tailorClient', fn ($q) => $q->where('linked_user_id', $client->id))
            ->latest('delivered_at')->first();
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
