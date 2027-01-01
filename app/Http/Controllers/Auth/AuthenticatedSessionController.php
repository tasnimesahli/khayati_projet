<?php
namespace App\Http\Controllers\Auth;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
class AuthenticatedSessionController extends Controller
{
    public function create(): View { return view('auth.login'); }
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'identifier' => ['required','string','max:255'],
            'password' => ['required','string'],
            'remember' => ['nullable','boolean'],
        ]);
        $key = Str::lower($data['identifier']).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['identifier' => __('auth.throttle', ['seconds' => RateLimiter::availableIn($key)])]);
        }
        $user = User::where('email', $data['identifier'])->orWhere('username', $data['identifier'])->first();
        if (! $user || ! Hash::check($data['password'], $user->password)) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages(['identifier' => __('auth.failed')]);
        }
        RateLimiter::clear($key);
        Auth::login($user, (bool) ($data['remember'] ?? false));
        $request->session()->regenerate();
        $request->session()->put('locale', $user->locale ?? 'fr');
        return redirect()->intended(route($user->isTailor() ? 'dashboard' : 'requests.index'))->with('status', __('auth.welcome_back', ['name' => $user->name]));
    }
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('home')->with('status', __('auth.logged_out'));
    }
}
