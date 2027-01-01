<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderModificationRequest;
use App\Models\Review;
use App\Models\TailorClient;
use App\Models\TailorProfile;
use App\Models\TailoringRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Approved interface-demo workflow, backend-first (2027-01-01). */
class StageElevenDemoWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function makeTailor(array $user = [], array $profile = []): User
    {
        $tailor = User::factory()->tailor()->create(array_merge(['phone' => '+212612345678'], $user));
        TailorProfile::factory()->create(array_merge([
            'user_id' => $tailor->id,
            'slug' => 'atelier-demo-'.$tailor->id,
            'shop_name' => 'Atelier Démo '.$tailor->id,
            'city' => 'Casablanca',
            'specialty' => 'Caftan',
            'average_rating' => 0,
            'reviews_count' => 0,
        ], $profile));
        return $tailor->fresh('tailorProfile');
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'first_name' => 'Nadia', 'last_name' => 'Benali', 'city' => 'Rabat',
            'phone' => '+212611111111', 'desired_date' => now()->addDays(25)->toDateString(),
            'garment_type' => 'Takchita',
            'description' => 'Takchita verte avec broderie dorée pour un mariage.',
            'measurements' => ['shoulders' => 43, 'chest' => 94, 'waist' => 78, 'hips' => 99,
                'sleeve' => 61, 'neck' => 37, 'length' => 142, 'notes' => 'Coupe ajustée'],
        ], $overrides);
    }

    public function test_complete_request_form_stores_all_fields_and_photo(): void
    {
        Storage::fake('public');
        $tailor = $this->makeTailor();
        $client = User::factory()->client()->create();
        $this->actingAs($client)->post(route('requests.store', $tailor->tailorProfile->slug),
            [...$this->payload(), 'inspiration_photo' => UploadedFile::fake()->image('inspi.jpg')])
            ->assertRedirect();
        $request = TailoringRequest::firstOrFail();
        $this->assertSame('Nadia', $request->first_name);
        $this->assertSame('Benali', $request->last_name);
        $this->assertSame('Rabat', $request->city);
        $this->assertSame('+212611111111', $request->phone);
        $this->assertSame('Takchita', $request->garment_type);
        $this->assertSame(now()->addDays(25)->toDateString(), $request->desired_date->toDateString());
        $this->assertEquals(94, $request->measurements['chest']);
        $this->assertNotNull($request->inspiration_photo_path);
        Storage::disk('public')->assertExists($request->inspiration_photo_path);
        $this->assertSame('request.received', $tailor->fresh()->notifications()->first()->data['event']);
    }

    public function test_accept_creates_prefilled_order_crm_card_and_tracking_notification_idempotently(): void
    {
        $tailor = $this->makeTailor();
        $client = User::factory()->client()->create(['email' => 'nadia@test.example']);
        $request = TailoringRequest::factory()->create([
            'client_id' => $client->id, 'tailor_id' => $tailor->id, 'status' => 'pending',
            ...collect($this->payload())->except('measurements')->all(),
            'measurements' => $this->payload()['measurements'],
        ]);

        $this->actingAs($tailor)->patch(route('requests.update', $request), ['status' => 'accepted'])
            ->assertRedirect(route('requests.show', $request));

        $order = Order::firstOrFail();
        $this->assertSame($request->id, $order->tailoring_request_id);
        $this->assertSame('Takchita', $order->clothing_type);
        $this->assertSame('pending', $order->status);
        $this->assertMatchesRegularExpression('/^KHY-\d{4}$/', $order->order_code);
        $this->assertMatchesRegularExpression('/^TRK-\d{4}-[A-Z0-9]{6}$/', $order->tracking_code);
        $this->assertSame('Rabat', $order->client_city);
        $this->assertSame('+212611111111', $order->client_phone);
        $this->assertStringContainsString('94', (string) $order->measurements_snapshot);
        $card = TailorClient::firstOrFail();
        $this->assertSame($client->id, $card->linked_user_id);
        $this->assertSame('Nadia Benali', $card->name);
        $this->assertSame($card->id, $order->tailor_client_id);

        $notification = $client->fresh()->notifications()->first();
        $this->assertSame('request.accepted', $notification->data['event']);
        $this->assertSame($order->tracking_code, $notification->data['params']['tracking_code']);
        $this->assertSame('client.orders.show', $notification->data['action_route']);

        // Idempotent: service re-accept creates no second order/card.
        app(\App\Services\TailoringRequestService::class)->respond($request->fresh(), $tailor, 'accepted');
        $this->assertSame(1, Order::count());
        $this->assertSame(1, TailorClient::count());
        // Sequential HTTP re-respond is refused by policy, still one order.
        $this->actingAs($tailor)->patch(route('requests.update', $request), ['status' => 'accepted'])
            ->assertForbidden();
        $this->assertSame(1, Order::count());
    }

    public function test_decline_notifies_client_and_creates_no_order(): void
    {
        $tailor = $this->makeTailor();
        $client = User::factory()->client()->create();
        $request = TailoringRequest::factory()->create([
            'client_id' => $client->id, 'tailor_id' => $tailor->id, 'status' => 'pending',
        ]);
        $this->actingAs($tailor)->patch(route('requests.update', $request), ['status' => 'declined'])
            ->assertRedirect();
        $this->assertSame(0, Order::count());
        $this->assertSame('request.declined', $client->fresh()->notifications()->first()->data['event']);
    }

    public function test_pending_request_edit_and_cancel_with_tailor_notifications_then_locked(): void
    {
        $tailor = $this->makeTailor();
        $client = User::factory()->client()->create();
        $request = TailoringRequest::factory()->create([
            'client_id' => $client->id, 'tailor_id' => $tailor->id, 'status' => 'pending',
        ]);
        $this->actingAs($client)->put(route('requests.edit.update', $request),
            $this->payload(['description' => 'Description modifiée de la demande en attente.']))
            ->assertRedirect(route('requests.show', $request));
        $request->refresh();
        $this->assertSame('Description modifiée de la demande en attente.', $request->description);
        $this->assertNotNull($request->modified_at);
        $this->assertSame('request.modified', $tailor->fresh()->notifications()->first()->data['event']);

        // Another client cannot edit/cancel.
        $other = User::factory()->client()->create();
        $this->actingAs($other)->put(route('requests.edit.update', $request), $this->payload())->assertForbidden();
        $this->actingAs($other)->post(route('requests.cancel', $request))->assertForbidden();

        $this->actingAs($client)->post(route('requests.cancel', $request))
            ->assertRedirect(route('requests.index'));
        $this->assertSame('cancelled', $request->fresh()->status);
        $this->assertNotNull($request->fresh()->cancelled_at);
        $this->assertContains('request.cancelled', $tailor->fresh()->notifications->map(fn ($n) => $n->data['event'])->all());

        // Locked after cancellation/acceptance.
        $this->actingAs($client)->put(route('requests.edit.update', $request), $this->payload())->assertForbidden();
        $accepted = TailoringRequest::factory()->create([
            'client_id' => $client->id, 'tailor_id' => $tailor->id, 'status' => 'accepted',
        ]);
        $this->actingAs($client)->put(route('requests.edit.update', $accepted), $this->payload())->assertForbidden();
        $this->actingAs($client)->post(route('requests.cancel', $accepted))->assertForbidden();
    }

    public function test_order_modification_request_accept_and_decline(): void
    {
        $tailor = $this->makeTailor();
        $client = User::factory()->client()->create();
        $card = TailorClient::factory()->create(['tailor_id' => $tailor->id, 'linked_user_id' => $client->id]);
        $order = Order::factory()->create([
            'tailor_id' => $tailor->id, 'tailor_client_id' => $card->id, 'status' => 'in_progress',
            'delivery_date' => now()->addDays(10)->toDateString(),
        ]);
        $newDate = now()->addDays(20)->toDateString();
        $this->actingAs($client)->post(route('orders.modification.store', $order), [
            'message' => 'Pouvez-vous décaler la livraison ?', 'requested_date' => $newDate,
        ])->assertRedirect();
        $modification = OrderModificationRequest::firstOrFail();
        $this->assertSame('pending', $modification->status);
        $this->assertSame('order.modification_requested', $tailor->fresh()->notifications()->first()->data['event']);

        // Duplicate pending blocked.
        $this->actingAs($client)->post(route('orders.modification.store', $order), [
            'message' => 'Autre modification en double.',
        ])->assertSessionHasErrors('message');

        $this->actingAs($tailor)->patch(route('orders.modification.respond', $modification), ['status' => 'accepted'])
            ->assertRedirect();
        $this->assertSame('accepted', $modification->fresh()->status);
        $this->assertSame($newDate, $order->fresh()->delivery_date->toDateString());
        $this->assertSame('order.modification_accepted', $client->fresh()->notifications()->first()->data['event']);

        // Decline path.
        $this->actingAs($client)->post(route('orders.modification.store', $order), [
            'message' => 'Changer la couleur du tissu.',
        ])->assertRedirect();
        $second = OrderModificationRequest::orderByDesc('id')->first();
        $this->actingAs($tailor)->patch(route('orders.modification.respond', $second), ['status' => 'declined'])
            ->assertRedirect();
        $this->assertSame('declined', $second->fresh()->status);
        $this->assertContains('order.modification_declined', $client->fresh()->notifications->map(fn ($n) => $n->data['event'])->all());

        // Delivered orders cannot be modified; strangers cannot request.
        $order->update(['status' => 'delivered']);
        $this->actingAs($client)->post(route('orders.modification.store', $order), [
            'message' => 'Trop tard pour modifier.',
        ])->assertSessionHasErrors('message');
    }

    public function test_client_contact_sync_updates_linked_card_notifies_and_order_snapshot_frozen(): void
    {
        $tailor = $this->makeTailor();
        $client = User::factory()->client()->create([
            'name' => 'Nadia Benali', 'first_name' => 'Nadia', 'last_name' => 'Benali',
            'phone' => '+212611111111', 'city' => 'Rabat', 'email' => 'sync@test.example',
        ]);
        $card = TailorClient::factory()->create([
            'tailor_id' => $tailor->id, 'linked_user_id' => $client->id,
            'name' => 'Nadia Benali', 'phone' => '+212611111111', 'city' => 'Rabat',
        ]);
        $manual = TailorClient::factory()->create([
            'tailor_id' => $tailor->id, 'linked_user_id' => null, 'phone' => '+212600000000',
        ]);
        $order = Order::factory()->create([
            'tailor_id' => $tailor->id, 'tailor_client_id' => $card->id,
            'measurements_snapshot' => 'Poitrine: 94 cm', 'client_phone' => '+212611111111',
        ]);

        $this->actingAs($client)->put(route('client.profile.update'), [
            'first_name' => 'Nadia', 'last_name' => 'Alaoui', 'email' => 'sync@test.example',
            'phone' => '+212622222222', 'city' => 'Casablanca',
        ])->assertRedirect(route('client.profile'));

        $card->refresh();
        $this->assertSame('Nadia Alaoui', $card->name);
        $this->assertSame('+212622222222', $card->phone);
        $this->assertSame('Casablanca', $card->city);
        $this->assertSame('+212600000000', $manual->fresh()->phone);
        $this->assertTrue($manual->fresh()->isManual());
        // Frozen order snapshot untouched.
        $this->assertSame('+212611111111', $order->fresh()->client_phone);
        $this->assertSame('Poitrine: 94 cm', $order->fresh()->measurements_snapshot);
        $notification = $tailor->fresh()->notifications()->first();
        $this->assertSame('client.info_updated', $notification->data['event']);
        $this->assertStringContainsString('téléphone', $notification->data['params']['fields']);
    }

    public function test_verified_review_only_after_delivery_editable_and_cache(): void
    {
        $tailor = $this->makeTailor();
        $client = User::factory()->client()->create();
        $slug = $tailor->tailorProfile->slug;
        $this->actingAs($client)->post(route('reviews.store', $slug), ['stars' => 5])
            ->assertSessionHasErrors('stars');
        $card = TailorClient::factory()->create(['tailor_id' => $tailor->id, 'linked_user_id' => $client->id]);
        $order = Order::factory()->create([
            'tailor_id' => $tailor->id, 'tailor_client_id' => $card->id, 'status' => 'delivered',
        ]);
        $this->actingAs($client)->post(route('reviews.store', $slug), ['stars' => 4, 'comment' => 'Très bien.'])
            ->assertRedirect();
        $review = Review::firstOrFail();
        $this->assertTrue($review->is_verified);
        $this->assertSame($order->id, $review->order_id);
        $this->actingAs($client)->post(route('reviews.store', $slug), ['stars' => 5, 'comment' => 'Excellent.'])
            ->assertRedirect();
        $this->assertSame(1, Review::count());
        $this->assertSame(5, Review::first()->stars);
        $profile = $tailor->tailorProfile->fresh();
        $this->assertSame(1, $profile->reviews_count);
        $this->assertEqualsWithDelta(5.0, (float) $profile->average_rating, 0.001);
        $this->assertSame('review.received', $tailor->fresh()->notifications()->first()->data['event']);
    }

    public function test_notification_and_privacy_preferences_respected(): void
    {
        $tailor = $this->makeTailor(['notify_requests' => false, 'show_whatsapp' => false, 'show_call' => false, 'show_city' => false]);
        $client = User::factory()->client()->create();
        $this->actingAs($client)->post(route('requests.store', $tailor->tailorProfile->slug), $this->payload())
            ->assertRedirect();
        $this->assertSame(0, $tailor->fresh()->notifications()->count());

        $this->actingAs($tailor)->put('/settings/preferences', [
            'locale' => 'fr', 'theme' => 'light', 'preferences_form' => 1,
            'notify_requests' => 1, 'notify_reviews' => 0, 'notify_orders' => 1,
            'show_phone' => 0, 'show_whatsapp' => 0, 'show_call' => 1, 'show_city' => 1,
        ])->assertRedirect();
        $tailor->refresh();
        $this->assertTrue($tailor->notify_requests);
        $this->assertFalse($tailor->notify_reviews);
        $this->assertFalse($tailor->show_phone);
        $this->assertTrue($tailor->show_call);
    }

    public function test_login_landings(): void
    {
        $tailor = User::factory()->tailor()->create(['email' => 'land-t@test.example', 'password' => bcrypt('password123')]);
        $this->post('/login', ['identifier' => 'land-t@test.example', 'password' => 'password123'])
            ->assertRedirect(route('dashboard'));
        $this->post('/logout');
        User::factory()->client()->create(['email' => 'land-c@test.example', 'password' => bcrypt('password123')]);
        $this->post('/login', ['identifier' => 'land-c@test.example', 'password' => 'password123'])
            ->assertRedirect(route('tailors.index'));
    }
}
