<?php
namespace App\Services;
use App\Models\Order;
use App\Models\OrderModificationRequest;
use App\Models\User;
use App\Notifications\OrderModificationAccepted;
use App\Notifications\OrderModificationDeclined;
use App\Notifications\OrderModificationRequested;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Client asks to change an in-progress order; tailor accepts or declines. */
class OrderModificationService
{
    public function request(Order $order, User $client, string $message, ?string $requestedDate): OrderModificationRequest
    {
        if ($order->tailorClient?->linked_user_id !== $client->id || ! $order->isInProgress()) {
            throw ValidationException::withMessages(['message' => __('marketplace.modification_not_allowed')]);
        }
        return DB::transaction(function () use ($order, $client, $message, $requestedDate) {
            $pending = OrderModificationRequest::where('order_id', $order->id)
                ->where('status', 'pending')->lockForUpdate()->exists();
            if ($pending) {
                throw ValidationException::withMessages(['message' => __('marketplace.modification_duplicate')]);
            }
            $modification = OrderModificationRequest::create([
                'order_id' => $order->id,
                'client_id' => $client->id,
                'message' => trim($message),
                'requested_date' => $requestedDate ?: null,
                'status' => 'pending',
            ]);
            $order->tailor->notify(new OrderModificationRequested(
                params: ['client_name' => $client->name, 'order_code' => $order->order_code],
                related: ['type' => 'order_modification_request', 'id' => $modification->id],
                actionRoute: 'orders.show',
                actionParams: ['order' => $order->id],
                actorId: $client->id,
            ));
            return $modification;
        });
    }

    public function respond(OrderModificationRequest $modification, User $tailor, string $status): OrderModificationRequest
    {
        return DB::transaction(function () use ($modification, $tailor, $status) {
            $locked = OrderModificationRequest::whereKey($modification->id)
                ->lockForUpdate()->with(['order', 'client'])->firstOrFail();
            if ($locked->order->tailor_id !== $tailor->id || ! $locked->isPending()
                || ! in_array($status, ['accepted', 'declined'], true)) {
                throw ValidationException::withMessages(['status' => __('marketplace.modification_not_pending')]);
            }
            $locked->update(['status' => $status, 'responded_at' => now()]);
            if ($status === 'accepted') {
                $order = $locked->order;
                $order->client_comment = trim(($order->client_comment ? $order->client_comment."\n" : '')
                    .__('marketplace.modification_note', ['message' => $locked->message]));
                if ($locked->requested_date) {
                    $order->delivery_date = $locked->requested_date;
                    $order->desired_date = $locked->requested_date;
                }
                $order->save();
            }
            $notification = $status === 'accepted' ? OrderModificationAccepted::class : OrderModificationDeclined::class;
            $locked->client->notify(new $notification(
                params: ['order_code' => $locked->order->order_code],
                related: ['type' => 'order', 'id' => $locked->order_id],
                actionRoute: 'client.orders.show',
                actionParams: ['order' => $locked->order_id],
                actorId: $tailor->id,
            ));
            return $locked->fresh(['order', 'client']);
        });
    }
}
