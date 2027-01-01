<?php
namespace App\Http\Controllers;
use App\Http\Requests\StorePortfolioItemRequest;
use App\Http\Requests\UpdatePortfolioItemRequest;
use App\Models\PortfolioItem;
use App\Services\PortfolioService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
class PortfolioController extends Controller
{
    public function __construct(private readonly PortfolioService $service) {}

    public function index(Request $request): View
    {
        return view('portfolio.index', [
            'items' => $request->user()->portfolioItems()
                ->with('images')->orderBy('sort_order')->orderByDesc('created_at')->get(),
            'user' => $request->user()->load('tailorProfile'),
        ]);
    }

    public function store(StorePortfolioItemRequest $request): RedirectResponse
    {
        $photos = $request->file('photos') ?: array_filter([$request->file('image')]);
        $this->service->create($request->user(), array_values($photos), $request->validated());
        return back(fallback: route('portfolio.index'))->with('status', __('marketplace.portfolio_saved'));
    }

    public function update(UpdatePortfolioItemRequest $request, PortfolioItem $portfolioItem): RedirectResponse
    {
        $this->authorize('update', $portfolioItem);
        $this->service->update($portfolioItem, $request->validated(), array_values($request->file('photos', []) ?: []), array_map('intval', $request->input('remove_photos', []) ?: []), $request->file('image'));
        return back(fallback: route('portfolio.index'))->with('status', __('marketplace.portfolio_updated'));
    }

    public function destroy(Request $request, PortfolioItem $portfolioItem): RedirectResponse
    {
        $this->authorize('delete', $portfolioItem);
        $this->service->delete($portfolioItem);
        return back(fallback: route('portfolio.index'))->with('status', __('marketplace.portfolio_deleted'));
    }
}
