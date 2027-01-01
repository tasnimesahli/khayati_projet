<?php
namespace App\Http\Controllers;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
class HomeController extends Controller
{
    public function index(): View { return view('home'); }
    public function updateLocale(Request $request): RedirectResponse
    {
        $validated = $request->validate(['locale' => ['required', 'in:fr,ar,en']]);
        $request->session()->put('locale', $validated['locale']);
        $request->user()?->update(['locale' => $validated['locale']]);
        return redirect()->back();
    }
}
