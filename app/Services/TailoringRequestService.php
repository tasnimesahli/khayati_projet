<?php
namespace App\Services;
use App\Models\TailoringRequest;
use App\Models\User;
use App\Notifications\TailoringRequestAccepted;
use App\Notifications\TailoringRequestDeclined;
use App\Notifications\TailoringRequestReceived;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
class TailoringRequestService
{
    public function create(User $client, User $tailor, string $description): TailoringRequest
    {
        if (! $client->isClient() || ! $tailor->isTailor() || $client->id === $tailor->id) {
            throw ValidationException::withMessages(['description' => __('marketplace.request_not_allowed')]);
        }
        return DB::transaction(function () use ($client, $tailor, $description) {
            $duplicate = TailoringRequest::where('client_id', $client->id)
                ->where('tailor_id', $tailor->id)->where('status', 'pending')
                ->lockForUpdate()->exists();
            if ($duplicate) {
                throw ValidationException::withMessages(['description' => __('marketplace.request_duplicate_pending')]);
            }
            $request = TailoringRequest::create([
                'client_id' => $client->id,
                'tailor_id' => $tailor->id,
                'description' => trim($description),
                'status' => 'pending',
            ]);
            $tailor->notify(new TailoringRequestReceived(
                params: ['client_name' => $client->name],
                related: ['type' => 'tailoring_request', 'id' => $request->id],
                actionRoute: 'requests.show',
                actionParams: ['tailoringRequest' => $request->id],
                actorId: $client->id,
            ));
            return $request;
        });
    }

    public function respond(TailoringRequest $request, User $tailor, string $status): TailoringRequest
    {
        return DB::transaction(function () use ($request, $tailor, $status) {
            $locked = TailoringRequest::whereKey($request->id)->lockForUpdate()->firstOrFail();
            if ($locked->tailor_id !== $tailor->id || $locked->status !== 'pending' || ! in_array($status, ['accepted','declined'], true)) {
                throw ValidationException::withMessages(['status' => __('marketplace.request_not_pending')]);
            }
            $locked->update(['status' => $status, 'responded_at' => now()]);
            $notification = $status === 'accepted' ? TailoringRequestAccepted::class : TailoringRequestDeclined::class;
            $locked->client->notify(new $notification(
                params: ['tailor_name' => $tailor->tailorProfile?->shop_name ?: $tailor->name],
                related: ['type' => 'tailoring_request', 'id' => $locked->id],
                actionRoute: 'requests.show',
                actionParams: ['tailoringRequest' => $locked->id],
                actorId: $tailor->id,
            ));
            return $locked->fresh(['client','tailor.tailorProfile']);
        });
    }
}
