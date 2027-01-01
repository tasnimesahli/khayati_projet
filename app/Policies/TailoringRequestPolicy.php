<?php
namespace App\Policies;
use App\Models\TailoringRequest;
use App\Models\User;
class TailoringRequestPolicy
{
    public function view(User $user, TailoringRequest $request): bool
    {
        return $user->id === $request->client_id || $user->id === $request->tailor_id;
    }
    public function respond(User $user, TailoringRequest $request): bool
    {
        return $user->isTailor() && $user->id === $request->tailor_id && $request->status === 'pending';
    }
    /** Client may edit/cancel only while the request is still En attente. */
    public function update(User $user, TailoringRequest $request): bool
    {
        return $user->isClient() && $user->id === $request->client_id && $request->status === 'pending';
    }
    public function cancel(User $user, TailoringRequest $request): bool
    {
        return $this->update($user, $request);
    }
}
