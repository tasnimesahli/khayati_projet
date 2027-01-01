<?php
namespace App\Http\Controllers;
use App\Http\Requests\UpdateProfileRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use App\Models\TailorProfile;
class ProfileController extends Controller
{
    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $user = $request->user();
        if ($request->hasFile('avatar')) {
            if ($user->avatar_path && ! str_starts_with($user->avatar_path, 'http')) {
                Storage::disk('public')->delete($user->avatar_path);
            }
            $data['avatar_path'] = $request->file('avatar')->store('avatars', 'public');
        }
        $user->update(collect($data)->only(['name','email','phone','avatar_path'])->all());
        if ($user->isTailor()) {
            $profileData = collect($data)->only(['shop_name','city','specialty','bio'])->all();
            if (! $user->tailorProfile) {
                $base = Str::slug(($profileData['shop_name'] ?? $user->name).'-'.($profileData['city'] ?? 'maroc')) ?: 'atelier';
                $slug = $base; $i = 2;
                while (TailorProfile::where('slug', $slug)->exists()) { $slug = $base.'-'.$i++; }
                $profileData['slug'] = $slug;
            }
            $user->tailorProfile()->updateOrCreate([], $profileData);
        } else {
            $user->clientProfile()->updateOrCreate([], collect($data)->only(['address','gender'])->all());
        }
        return back()->with('status', __('auth.profile_saved'));
    }
}
