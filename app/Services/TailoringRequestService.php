<?php
namespace App\Services;
use App\Models\Order;
use App\Models\TailorClient;
use App\Models\TailoringRequest;
use App\Models\User;
use App\Notifications\TailoringRequestAccepted;
use App\Notifications\TailoringRequestCancelled;
use App\Notifications\TailoringRequestDeclined;
use App\Notifications\TailoringRequestModified;
use App\Notifications\TailoringRequestReceived;
use App\Support\PublicUploads;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Approved demo workflow: complete request form, pending edit/cancel,
 * accept -> pre-filled order + CRM card + tracking-code notification.
 */
class TailoringRequestService
{
    public function __construct(private readonly CodeSequenceService $codes) {}

    /** @param array<string, mixed> $data validated form data */
    public function create(User $client, User $tailor, array $data, ?UploadedFile $photo = null): TailoringRequest
    {
        if (! $client->isClient() || ! $tailor->isTailor() || $client->id === $tailor->id) {
            throw ValidationException::withMessages(['description' => __('marketplace.request_not_allowed')]);
        }
        return DB::transaction(function () use ($client, $tailor, $data, $photo) {
            $duplicate = TailoringRequest::where('client_id', $client->id)
                ->where('tailor_id', $tailor->id)->where('status', 'pending')
                ->lockForUpdate()->exists();
            if ($duplicate) {
                throw ValidationException::withMessages(['description' => __('marketplace.request_duplicate_pending')]);
            }
            $request = TailoringRequest::create([
                ...$this->requestAttributes($data),
                'client_id' => $client->id,
                'tailor_id' => $tailor->id,
                'status' => 'pending',
                'inspiration_photo_path' => $photo?->store('inspiration', 'public'),
            ]);
            $tailor->notify(new TailoringRequestReceived(
                params: ['client_name' => $request->clientFullName()],
                related: ['type' => 'tailoring_request', 'id' => $request->id],
                actionRoute: 'requests.show',
                actionParams: ['tailoringRequest' => $request->id],
                actorId: $client->id,
            ));
            return $request;
        });
    }

    /** Client edits a still-pending request; tailor sees the latest version. */
    public function updatePending(TailoringRequest $request, User $client, array $data, ?UploadedFile $photo = null): TailoringRequest
    {
        return DB::transaction(function () use ($request, $client, $data, $photo) {
            $locked = TailoringRequest::whereKey($request->id)->lockForUpdate()->firstOrFail();
            if ($locked->client_id !== $client->id || ! $locked->isPending()) {
                throw ValidationException::withMessages(['description' => __('marketplace.request_locked')]);
            }
            $attributes = $this->requestAttributes($data);
            if ($photo) {
                if ($locked->inspiration_photo_path) {
                    PublicUploads::deleteIfOwned($locked->inspiration_photo_path);
                }
                $attributes['inspiration_photo_path'] = $photo->store('inspiration', 'public');
            }
            $locked->update([...$attributes, 'modified_at' => now()]);
            $locked->tailor->notify(new TailoringRequestModified(
                params: ['client_name' => $locked->clientFullName()],
                related: ['type' => 'tailoring_request', 'id' => $locked->id],
                actionRoute: 'requests.show',
                actionParams: ['tailoringRequest' => $locked->id],
                actorId: $client->id,
            ));
            return $locked->fresh(['client', 'tailor.tailorProfile']);
        });
    }

    public function cancel(TailoringRequest $request, User $client): TailoringRequest
    {
        return DB::transaction(function () use ($request, $client) {
            $locked = TailoringRequest::whereKey($request->id)->lockForUpdate()->firstOrFail();
            if ($locked->client_id !== $client->id || ! $locked->isPending()) {
                throw ValidationException::withMessages(['description' => __('marketplace.request_locked')]);
            }
            $locked->update(['status' => 'cancelled', 'cancelled_at' => now()]);
            $locked->tailor->notify(new TailoringRequestCancelled(
                params: ['client_name' => $locked->clientFullName()],
                related: ['type' => 'tailoring_request', 'id' => $locked->id],
                actionRoute: 'requests.index',
                actorId: $client->id,
            ));
            return $locked->fresh();
        });
    }

    /**
     * Tailor accepts/declines. Accepting atomically creates the pre-filled
     * order and the linked CRM card; re-accepting is idempotent (the unique
     * orders.tailoring_request_id plus the status check prevent doubles).
     */
    public function respond(TailoringRequest $request, User $tailor, string $status): TailoringRequest
    {
        return DB::transaction(function () use ($request, $tailor, $status) {
            $locked = TailoringRequest::whereKey($request->id)->lockForUpdate()
                ->with(['client', 'order'])->firstOrFail();
            if ($locked->tailor_id !== $tailor->id || ! in_array($status, ['accepted', 'declined'], true)) {
                throw ValidationException::withMessages(['status' => __('marketplace.request_not_pending')]);
            }
            if ($locked->status === 'accepted' && $status === 'accepted' && $locked->order) {
                return $locked->fresh(['client', 'tailor.tailorProfile', 'order']);
            }
            if (! $locked->isPending()) {
                throw ValidationException::withMessages(['status' => __('marketplace.request_not_pending')]);
            }

            if ($status === 'declined') {
                $locked->update(['status' => 'declined', 'responded_at' => now()]);
                $locked->client->notify(new TailoringRequestDeclined(
                    params: ['tailor_name' => $this->tailorName($tailor)],
                    related: ['type' => 'tailoring_request', 'id' => $locked->id],
                    actionRoute: 'requests.show',
                    actionParams: ['tailoringRequest' => $locked->id],
                    actorId: $tailor->id,
                ));
                return $locked->fresh(['client', 'tailor.tailorProfile']);
            }

            $card = $this->createOrLinkCrmCard($locked, $tailor);
            $codes = $this->codes->generateOrderCodes();
            $order = Order::create([
                'tailor_id' => $tailor->id,
                'tailor_client_id' => $card->id,
                'tailoring_request_id' => $locked->id,
                'order_code' => $codes['order_code'],
                'tracking_code' => $codes['tracking_code'],
                'clothing_type' => $locked->garment_type ?: 'Couture',
                'description' => $locked->description,
                // Frozen snapshot: later profile edits never change this order.
                'measurements_snapshot' => $locked->measurementsSnapshotText(),
                'status' => 'pending',
                'price' => 0,
                'advance_payment' => 0,
                'currency' => 'MAD',
                'delivery_date' => $locked->desired_date,
                'desired_date' => $locked->desired_date,
                'client_city' => $locked->city,
                'client_phone' => $locked->phone,
                'inspiration_photo_path' => $locked->inspiration_photo_path,
            ]);
            $order->statusHistory()->create([
                'from_status' => null, 'to_status' => 'pending',
                'changed_by_user_id' => $tailor->id, 'created_at' => now(),
            ]);
            $locked->update(['status' => 'accepted', 'responded_at' => now()]);
            $locked->client->notify(new TailoringRequestAccepted(
                params: [
                    'tailor_name' => $this->tailorName($tailor),
                    'order_code' => $order->order_code,
                    'tracking_code' => $order->tracking_code,
                ],
                related: ['type' => 'order', 'id' => $order->id],
                actionRoute: 'client.orders.show',
                actionParams: ['order' => $order->id],
                actorId: $tailor->id,
            ));
            return $locked->fresh(['client', 'tailor.tailorProfile', 'order']);
        });
    }

    private function createOrLinkCrmCard(TailoringRequest $request, User $tailor): TailorClient
    {
        $m = $request->measurements ?? [];
        $attributes = [
            'name' => $request->clientFullName(),
            'phone' => $request->phone ?: $request->client->phone,
            'email' => $request->client->email,
            'city' => $request->city,
            'shoulders' => $this->measureText($m, 'shoulders'),
            'chest' => $this->measureText($m, 'chest'),
            'waist' => $this->measureText($m, 'waist'),
            'hips' => $this->measureText($m, 'hips'),
            'sleeves' => $this->measureText($m, 'sleeve'),
            'neck' => $this->measureText($m, 'neck'),
            'total_length' => $this->measureText($m, 'length'),
            'notes' => $m['notes'] ?? null,
        ];
        $card = TailorClient::where('tailor_id', $tailor->id)
            ->where('linked_user_id', $request->client_id)->lockForUpdate()->first();
        if ($card) {
            // Contact info stays in sync; keep tailor-entered measurements
            // unless the request carries new ones.
            $card->update(array_filter($attributes, fn ($v) => $v !== null && $v !== ''));
            return $card->fresh();
        }
        return TailorClient::create([
            ...$attributes,
            'tailor_id' => $tailor->id,
            'linked_user_id' => $request->client_id,
        ]);
    }

    private function measureText(array $measurements, string $field): ?string
    {
        $value = $measurements[$field] ?? null;
        return ($value === null || $value === '') ? null : (string) $value;
    }

    private function tailorName(User $tailor): string
    {
        return $tailor->tailorProfile?->shop_name ?: $tailor->name;
    }

    /** @param array<string, mixed> $data @return array<string, mixed> */
    private function requestAttributes(array $data): array
    {
        $measurements = [];
        foreach (TailoringRequest::MEASUREMENT_FIELDS as $field) {
            $value = $data['measurements'][$field] ?? null;
            $measurements[$field] = ($value === '' || $value === null) ? null : (float) $value;
        }
        $measurements['notes'] = $data['measurements']['notes'] ?? null;

        return [
            'first_name' => trim((string) ($data['first_name'] ?? '')) ?: null,
            'last_name' => trim((string) ($data['last_name'] ?? '')) ?: null,
            'city' => $data['city'] ?? null,
            'phone' => $data['phone'] ?? null,
            'desired_date' => $data['desired_date'] ?? null,
            'garment_type' => $data['garment_type'] ?? null,
            'description' => trim((string) $data['description']),
            'measurements' => $measurements,
        ];
    }
}
