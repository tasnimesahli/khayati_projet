<?php
namespace App\Http\Controllers;
use App\Models\Review;
use App\Services\TailorDiscoveryService;
use App\Support\Cities;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
class HomeController extends Controller
{
    public function index(TailorDiscoveryService $discovery): View
    {
        return view('home', [
            'featuredTailors' => $discovery->featured(24),
            'cities' => Cities::ALL,
            'specialties' => $discovery->specialties(),
            'categories' => ['Caftan', 'Takchita', 'Djellaba', 'Costume', 'Retouches'],
            'latestReviews' => Review::with(['client:id,name,avatar_path', 'tailor:id,name', 'tailor.tailorProfile'])
                ->latest()->limit(6)->get(),
        ]);
    }
    public function updateLocale(Request $request): RedirectResponse
    {
        $validated = $request->validate(['locale' => ['required', 'in:fr,ar,en']]);
        $request->session()->put('locale', $validated['locale']);
        $request->user()?->update(['locale' => $validated['locale']]);
        return redirect()->back();
    }
}
