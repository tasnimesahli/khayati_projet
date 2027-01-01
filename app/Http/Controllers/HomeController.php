<?php
namespace App\Http\Controllers;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use App\Services\TailorDiscoveryService;
use Illuminate\View\View;
class HomeController extends Controller
{
    public function index(TailorDiscoveryService $discovery): View
    {
        return view('home', ['featuredTailors' => $discovery->featured()]);
    }
    public function updateLocale(Request $request): RedirectResponse
    {
        $validated = $request->validate(['locale' => ['required', 'in:fr,ar,en']]);
        $request->session()->put('locale', $validated['locale']);
        $request->user()?->update(['locale' => $validated['locale']]);
        return redirect()->back();
    }
}
