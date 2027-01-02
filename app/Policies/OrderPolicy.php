<?php
namespace App\Policies;
use App\Models\Order;
use App\Models\User;
class OrderPolicy
{
    public function viewAny(User $user): bool { return $user->isTailor(); }
    public function create(User $user): bool { return $user->isTailor(); }
    public function view(User $user, Order $order): bool
    {
        return ($user->isTailor() && $user->id === $order->tailor_id)
            || ($user->isClient() && $order->tailorClient?->linked_user_id === $user->id);
    }
    public function update(User $user, Order $order): bool { return $user->isTailor() && $user->id === $order->tailor_id; }
    public function delete(User $user, Order $order): bool { return $this->update($user, $order); }
}
