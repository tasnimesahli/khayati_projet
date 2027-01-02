<?php
namespace App\Http\Controllers;
use App\Http\Requests\StoreReviewRequest;
use App\Services\ReviewService;
use App\Services\TailorDiscoveryService;
use Illuminate\Http\RedirectResponse;
class ReviewController extends Controller
{
    public function __construct(
        private readonly ReviewService $service,
        private readonly TailorDiscoveryService $discovery,
    ) {}

    public function store(StoreReviewRequest $request, string $slug): RedirectResponse
    {
        $tailor = $this->discovery->findBySlug($slug);
        $this->service->createOrUpdate($request->user(), $tailor, (int) $request->validated('stars'), $request->validated('comment'));
        return back()->with('status', __('marketplace.review_saved'));
    }
}
