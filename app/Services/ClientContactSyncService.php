<?php
namespace App\Services;
use App\Models\TailorClient;
use App\Models\User;
use App\Notifications\ClientInfoUpdated;

/**
 * Approved sync rule: client contact info (nom, prénom, téléphone, ville)
 * updates automatically on linked CRM cards with a tailor notification.
 * Order snapshots are never touched; manual cards are tailor-only.
 */
class ClientContactSyncService
{
    /** @param array<string, mixed> $before values before the profile update */
    public function sync(User $client, array $before): void
    {
        if (! $client->isClient()) {
            return;
        }
        $changed = [];
        foreach (['name', 'phone', 'city'] as $field) {
            if ((string) ($before[$field] ?? '') !== (string) ($client->{$field} ?? '')) {
                $changed[] = $field;
            }
        }
        if ($changed === []) {
            return;
        }
        $cards = TailorClient::where('linked_user_id', $client->id)->with('tailor')->get();
        foreach ($cards as $card) {
            $card->update([
                'name' => $client->name,
                'phone' => $client->phone,
                'city' => $client->city,
                'email' => $client->email,
            ]);
            if ($card->tailor && $card->tailor->id !== $client->id) {
                $card->tailor->notify(new ClientInfoUpdated(
                    params: [
                        'client_name' => $client->name,
                        'fields' => collect($changed)
                            ->map(fn ($f) => __('marketplace.contact_field_'.$f))
                            ->implode(', '),
                    ],
                    related: ['type' => 'tailor_client', 'id' => $card->id],
                    actionRoute: 'clients.show',
                    actionParams: ['tailorClient' => $card->id],
                    actorId: $client->id,
                ));
            }
        }
    }
}
