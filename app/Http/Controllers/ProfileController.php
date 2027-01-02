<?php
namespace App\Http\Controllers;
use App\Http\Requests\UpdateProfileRequest;
use App\Models\TailorProfile;
use App\Services\ClientContactSyncService;
use App\Support\PublicUploads;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;

class ProfileController extends Controller
{
    public function __construct(private readonly ClientContactSyncService $sync) {}

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $user = $request->user();
        $before = $user->only(['name', 'phone', 'city']);
        if ($request->hasFile('avatar')) {
            if ($user->avatar_path && ! str_starts_with($user->avatar_path, 'http')) {
                PublicUploads::deleteIfOwned($user->avatar_path);
            }
            $data['avatar_path'] = $request->file('avatar')->store('avatars', 'public');
        }
        $user->fill(collect($data)->only(['name', 'first_name', 'last_name', 'email', 'phone', 'city', 'avatar_path'])->all());
        if ($user->isTailor() && ! empty($data['username'])) {
            $user->username = $data['username'];
        }
        $user->syncFullName();
        $user->save();
        if ($user->isTailor()) {
            $profileData = collect($data)->only(['shop_name', 'city', 'specialty', 'bio', 'address', 'highlights'])
                ->filter(fn ($v) => $v !== null)->all();
            if (! $user->tailorProfile) {
                $base = Str::slug(($profileData['shop_name'] ?? $user->name).'-'.($profileData['city'] ?? 'maroc')) ?: 'atelier';
                $slug = $base; $i = 2;
                while (TailorProfile::where('slug', $slug)->exists()) { $slug = $base.'-'.$i++; }
                $profileData['slug'] = $slug;
                $profileData['city'] = $profileData['city'] ?? 'Casablanca';
            }
            $user->tailorProfile()->updateOrCreate([], $profileData);
        } else {
            $user->clientProfile()->updateOrCreate([], collect($data)->only(['address', 'gender'])->all());
            $this->sync->sync($user->fresh(), $before);
        }
        return back()->with('status', __('auth.profile_saved'));
    }
}
