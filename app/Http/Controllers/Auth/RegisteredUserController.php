<?php
namespace App\Http\Controllers\Auth;
use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterRequest;
use App\Models\TailorProfile;
use App\Models\User;
use App\Notifications\AccountWelcome;
use App\Support\Cities;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.register', ['cities' => Cities::ALL]);
    }
    public function store(RegisterRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $user = DB::transaction(function () use ($data, $request) {
            $fullName = trim(($data['first_name'] ?? '').' '.($data['last_name'] ?? '')) ?: ($data['name'] ?? '');
            $user = User::create([
                'name' => $fullName,
                'first_name' => $data['first_name'] ?? null,
                'last_name' => $data['last_name'] ?? null,
                'city' => $data['city'] ?? null,
                'username' => $data['role'] === User::ROLE_TAILOR ? $data['username'] : null,
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'password' => $data['password'],
                'role' => $data['role'],
                'locale' => $request->session()->get('locale', 'fr'),
            ]);
            if ($user->isTailor()) {
                $base = Str::slug(($data['shop_name'] ?? $data['name']).'-'.($data['city'] ?? 'maroc')) ?: 'atelier';
                $slug = $base; $i = 2;
                while (TailorProfile::where('slug', $slug)->exists()) { $slug = $base.'-'.$i++; }
                $user->tailorProfile()->create([
                    'slug' => $slug, 'shop_name' => $data['shop_name'], 'city' => $data['city'],
                    'specialty' => $data['specialty'] ?? null, 'bio' => $data['bio'] ?? null,
                ]);
            } else {
                $user->clientProfile()->create([
                    'address' => $data['address'] ?? null, 'gender' => $data['gender'] ?? null,
                ]);
            }
            $user->notify(new AccountWelcome(
                params: ['name' => $user->name],
                related: ['type' => 'user', 'id' => $user->id],
                actionRoute: $user->isTailor() ? 'dashboard' : 'tailors.index',
            ));
            return $user;
        });
        Auth::login($user);
        $request->session()->regenerate();
        return redirect()->route($user->isTailor() ? 'dashboard' : 'tailors.index')->with('status', __('auth.registered'));
    }
}
