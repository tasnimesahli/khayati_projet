<?php
namespace App\Services;
use App\Models\Order;
use App\Models\TailorClient;
use App\Models\User;
use App\Notifications\OrderReady;
use App\Notifications\OrderStatusChanged;
use App\Notifications\OrderUpdated;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
class OrderService
{
    public function __construct(private readonly CodeSequenceService $codes) {}

    public function create(User $tailor, array $data): Order
    {
        return DB::transaction(function () use ($tailor, $data) {
            $client = TailorClient::where('tailor_id', $tailor->id)->find($data['tailor_client_id']);
            if (! $client) {
                throw ValidationException::withMessages(['tailor_client_id' => __('workshop.client_not_owned')]);
            }
            $codes = $this->codes->generateOrderCodes();
            $order = Order::create([
                ...$data,
                'tailor_id' => $tailor->id,
                'order_code' => $codes['order_code'],
                'tracking_code' => $codes['tracking_code'],
                'measurements_snapshot' => $client->measurementsSnapshot() ?: null,
                'currency' => 'MAD',
            ]);
            $order->statusHistory()->create([
                'from_status' => null, 'to_status' => $order->status,
                'changed_by_user_id' => $tailor->id, 'created_at' => now(),
            ]);
            $this->notifyLinkedClient($order->fresh(['tailorClient.linkedUser']), 'updated', $tailor);
            return $order->fresh(['tailorClient.linkedUser','statusHistory']);
        });
    }

    /**
     * Any of the four statuses may be set (including moving back to correct a
     * mistake); every change is recorded in order_status_history.
     */
    public function update(Order $order, User $tailor, array $data): Order
    {
        return DB::transaction(function () use ($order, $tailor, $data) {
            $client = TailorClient::where('tailor_id', $tailor->id)->find($data['tailor_client_id']);
            if (! $client) {
                throw ValidationException::withMessages(['tailor_client_id' => __('workshop.client_not_owned')]);
            }
            $original = $order->only(['status','delivery_date','price','advance_payment','client_comment','tailor_client_id']);
            $order->update($data);
            $order->refresh();
            $statusChanged = $original['status'] !== $order->status;
            if ($statusChanged) {
                $order->statusHistory()->create([
                    'from_status' => $original['status'], 'to_status' => $order->status,
                    'changed_by_user_id' => $tailor->id, 'created_at' => now(),
                ]);
                // One notification per action: ready/status wins over generic update.
                $this->notifyLinkedClient($order->load('tailorClient.linkedUser'),
                    $order->status === 'completed' ? 'ready' : 'status', $tailor);
            } elseif ($this->importantFieldsChanged($original, $order)) {
                $this->notifyLinkedClient($order->load('tailorClient.linkedUser'), 'updated', $tailor);
            }
            return $order->fresh(['tailorClient.linkedUser','statusHistory']);
        });
    }

    public function delete(Order $order): void { $order->delete(); }

    private function importantFieldsChanged(array $original, Order $order): bool
    {
        $normalizeDate = fn ($v) => $v ? date('Y-m-d', strtotime((string) $v)) : null;
        return $normalizeDate($original['delivery_date']) !== $normalizeDate($order->delivery_date)
            || number_format((float) $original['price'], 2, '.', '') !== number_format((float) $order->price, 2, '.', '')
            || number_format((float) $original['advance_payment'], 2, '.', '') !== number_format((float) $order->advance_payment, 2, '.', '')
            || (string) ($original['client_comment'] ?? '') !== (string) ($order->client_comment ?? '');
    }

    private function notifyLinkedClient(Order $order, string $kind, User $actor): void
    {
        $recipient = $order->tailorClient?->linkedUser;
        if (! $recipient || $recipient->id === $actor->id || ! $recipient->isClient()) {
            return;
        }
        $params = [
            'order_code' => $order->order_code,
            'status' => __('workshop.status_'.$order->status, [], $recipient->locale ?? 'fr'),
        ];
        $related = ['type' => 'order', 'id' => $order->id];
        $notification = match ($kind) {
            'ready' => new OrderReady(params: $params, related: $related, actionRoute: 'client.orders.show', actionParams: ['order' => $order->id], actorId: $actor->id),
            'status' => new OrderStatusChanged(params: $params, related: $related, actionRoute: 'client.orders.show', actionParams: ['order' => $order->id], actorId: $actor->id),
            default => new OrderUpdated(params: $params, related: $related, actionRoute: 'client.orders.show', actionParams: ['order' => $order->id], actorId: $actor->id),
        };
        $recipient->notify($notification);
    }
}
