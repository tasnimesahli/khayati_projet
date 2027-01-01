<?php
namespace App\Policies;
use App\Models\TailorClient;
use App\Models\User;
class TailorClientPolicy
{
    public function viewAny(User $user): bool { return $user->isTailor(); }
    public function create(User $user): bool { return $user->isTailor(); }
    public function view(User $user, TailorClient $client): bool { return $user->isTailor() && $user->id === $client->tailor_id; }
    public function update(User $user, TailorClient $client): bool { return $this->view($user, $client); }
    public function delete(User $user, TailorClient $client): bool { return $this->view($user, $client); }
}
