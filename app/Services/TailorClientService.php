<?php
namespace App\Services;
use App\Models\TailorClient;
use App\Models\User;
use Illuminate\Validation\ValidationException;
class TailorClientService
{
    public function create(User $tailor, array $data): TailorClient
    {
        return $tailor->tailorClients()->create($data);
    }
    public function update(TailorClient $client, array $data): TailorClient
    {
        $client->update($data);
        return $client->fresh();
    }
    /**
     * Manual linking only (plan D2): exact client-account email plus explicit
     * confirmation in the form. Never auto-merge by email/phone.
     */
    public function linkByEmail(TailorClient $client, string $email): TailorClient
    {
        $account = User::clients()->whereRaw('LOWER(email) = ?', [mb_strtolower(trim($email))])->first();
        if (! $account) {
            throw ValidationException::withMessages(['email' => __('workshop.link_not_found')]);
        }
        $duplicate = TailorClient::where('tailor_id', $client->tailor_id)
            ->where('linked_user_id', $account->id)->whereKeyNot($client->id)->exists();
        if ($duplicate) {
            throw ValidationException::withMessages(['email' => __('workshop.link_duplicate')]);
        }
        $client->update(['linked_user_id' => $account->id]);
        return $client->fresh(['linkedUser']);
    }
    public function unlink(TailorClient $client): TailorClient
    {
        $client->update(['linked_user_id' => null]);
        return $client->fresh();
    }
    public function delete(TailorClient $client): void
    {
        // Orders cascade at the database level; the UI warns with the count first.
        $client->delete();
    }
}
