<?php
namespace App\Policies;
use App\Models\PortfolioItem;
use App\Models\User;
class PortfolioItemPolicy
{
    public function update(User $user, PortfolioItem $item): bool
    {
        return $user->isTailor() && $user->id === $item->tailor_id;
    }
    public function delete(User $user, PortfolioItem $item): bool
    {
        return $this->update($user, $item);
    }
}
