<?php
namespace App\Http\Controllers;
use App\Http\Requests\UpdateClientProfileRequest;
use App\Http\Requests\UpdateMeasurementsRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
class ClientProfileController extends Controller
{
    public function show(Request $request): View
    {
        return view('clients.profile', [
            'user' => $request->user()->load(['clientProfile','measurements']),
        ]);
    }

    public function update(UpdateClientProfileRequest $request): RedirectResponse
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
        $user->clientProfile()->updateOrCreate([], collect($data)->only(['address','gender'])->all());
        return redirect()->route('client.profile')->with('status', __('marketplace.client_profile_saved'));
    }

    public function updateMeasurements(UpdateMeasurementsRequest $request): RedirectResponse
    {
        $request->user()->measurements()->updateOrCreate([], $request->validated());
        return redirect()->route('client.profile')->with('status', __('marketplace.measurements_saved'));
    }
}
