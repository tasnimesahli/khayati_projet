<?php
namespace App\Http\Controllers;
use App\Support\PublicUploads;
use App\Support\Cities;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
class SettingsController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user()->load(['tailorProfile','clientProfile']);
        return view('settings.index', [
            'user' => $user, 'cities' => Cities::ALL,
            'history' => $this->historyCounts($user),
        ]);
    }
    public function preferences(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'locale' => ['required', Rule::in(['fr','ar','en'])],
            'theme' => ['required', Rule::in(['system','light','dark'])],
            'notify_requests' => ['nullable', 'boolean'],
            'notify_reviews' => ['nullable', 'boolean'],
            'notify_orders' => ['nullable', 'boolean'],
            'show_phone' => ['nullable', 'boolean'],
            'show_whatsapp' => ['nullable', 'boolean'],
            'show_call' => ['nullable', 'boolean'],
            'show_city' => ['nullable', 'boolean'],
        ]);
        foreach (['notify_requests','notify_reviews','notify_orders','show_phone','show_whatsapp','show_call','show_city'] as $toggle) {
            if ($request->has($toggle) || $request->boolean('preferences_form')) {
                $data[$toggle] = $request->boolean($toggle);
            }
        }
        $request->user()->update($data);
        $request->session()->put('locale', $data['locale']);
        return back()->with('status', __('auth.preferences_saved'));
    }
    public function theme(Request $request): RedirectResponse
    {
        $data = $request->validate(['theme' => ['required', Rule::in(['system','light','dark'])]]);
        $request->user()->update($data);
        return back();
    }
    public function destroy(Request $request): RedirectResponse
    {
        $request->validate(['password' => ['required','current_password']]);
        $user = $request->user();
        if ($user->avatar_path && ! str_starts_with($user->avatar_path, 'http')) {
            PublicUploads::deleteIfOwned($user->avatar_path);
        }
        Auth::guard('web')->logout();
        $user->delete(); // FK cascades + notification cleanup in User::booted
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('home')->with('status', __('auth.account_deleted'));
    }
    /** @return array<string,int> */
    private function historyCounts($user): array
    {
        return [
            'orders' => $user->orders()->count(),
            'tailor_clients' => $user->tailorClients()->count(),
            'requests' => $user->sentRequests()->count() + $user->receivedRequests()->count(),
            'reviews' => $user->writtenReviews()->count() + $user->receivedReviews()->count(),
            'portfolio' => $user->portfolioItems()->count(),
        ];
    }
}
