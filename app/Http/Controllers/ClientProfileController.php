<?php
namespace App\Http\Controllers;
use App\Http\Requests\UpdateClientProfileRequest;
use App\Http\Requests\UpdateMeasurementsRequest;
use App\Services\ClientContactSyncService;
use App\Support\PublicUploads;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ClientProfileController extends Controller
{
    public function __construct(private readonly ClientContactSyncService $sync) {}

    public function show(Request $request): View
    {
        $user = $request->user()->load(['clientProfile', 'measurements']);
        return view('clients.profile', [
            'user' => $user,
            'requests' => $user->sentRequests()->with(['tailor:id,name,avatar_path', 'tailor.tailorProfile', 'order'])
                ->latest()->limit(10)->get(),
            'orders' => \App\Models\Order::query()
                ->with(['tailor:id,name,phone', 'tailor.tailorProfile', 'tailorClient:id,name,linked_user_id'])
                ->whereHas('tailorClient', fn ($q) => $q->where('linked_user_id', $user->id))
                ->latest()->limit(10)->get(),
        ]);
    }

    public function update(UpdateClientProfileRequest $request): RedirectResponse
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
        $user->syncFullName();
        $user->save();
        $user->clientProfile()->updateOrCreate([], collect($data)->only(['address', 'gender'])->all());
        // Contact sync: linked CRM cards + tailor notification.
        $this->sync->sync($user->fresh(), $before);
        return redirect()->route('client.profile')->with('status', __('marketplace.client_profile_saved'));
    }

    public function updateMeasurements(UpdateMeasurementsRequest $request): RedirectResponse
    {
        // Profile measurements prefill future requests only; existing order
        // snapshots are frozen and never rewritten here.
        $request->user()->measurements()->updateOrCreate([], $request->validated());
        return redirect()->route('client.profile')->with('status', __('marketplace.measurements_saved'));
    }
}
