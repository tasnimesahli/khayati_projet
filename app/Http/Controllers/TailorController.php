<?php

namespace App\Http\Controllers;

use App\Services\ReviewService;
use App\Services\TailorDiscoveryService;
use App\Support\Cities;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TailorController extends Controller
{
    public function __construct(private readonly TailorDiscoveryService $discovery) {}

    public function index(Request $request): View
    {
        return $this->listing($request, 'explore');
    }

    public function search(Request $request): View
    {
        return $this->listing($request, 'search');
    }

    public function show(string $slug, ReviewService $reviewsService): View
    {
        $tailor = $this->discovery->findBySlug($slug);
        $portfolio = $tailor->portfolioItems()
            ->with('images')
            ->orderBy('sort_order')
            ->orderByDesc('created_at')
            ->get();
        $reviews = $tailor->receivedReviews()
            ->with('client:id,name,avatar_path')
            ->latest()
            ->paginate(5, ['*'], 'reviews_page')
            ->withQueryString();

        $ownReview = auth()->user()?->isClient()
            ? $tailor->receivedReviews()->where('client_id', auth()->id())->latest()->first()
            : null;
        $hasPendingRequest = auth()->user()?->isClient()
            ? $tailor->receivedRequests()->where('client_id', auth()->id())->where('status', 'pending')->exists()
            : false;

        $canReview = auth()->user()?->isClient()
            ? $reviewsService->deliveredOrder(auth()->user(), $tailor) !== null
            : false;
        $clientMeasurements = auth()->user()?->isClient() ? auth()->user()->measurements : null;

        return view('tailors.show', compact('tailor', 'portfolio', 'reviews', 'ownReview', 'hasPendingRequest', 'canReview', 'clientMeasurements')
            + ['cities' => Cities::ALL]);
    }

    private function listing(Request $request, string $mode): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:80'],
            'specialty' => ['nullable', 'string', 'max:120'],
            'min_rating' => ['nullable', 'numeric', 'min:0', 'max:5'],
            'sort' => ['nullable', 'in:rating,name,reviews'],
        ]);

        return view('tailors.index', [
            'mode' => $mode,
            'filters' => $filters,
            'tailors' => $this->discovery->search($filters),
            'cities' => Cities::ALL,
            'specialties' => $this->discovery->specialties(),
        ]);
    }
}
