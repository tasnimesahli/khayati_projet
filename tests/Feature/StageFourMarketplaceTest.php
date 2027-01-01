<?php

namespace Tests\Feature;

use App\Models\Measurement;
use App\Models\Order;
use App\Models\TailorClient;
use App\Models\PortfolioItem;
use App\Models\Review;
use App\Models\TailorProfile;
use App\Models\TailoringRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StageFourMarketplaceTest extends TestCase
{
    use RefreshDatabase;

    private function makeTailor(array $user = [], array $profile = []): User
    {
        $tailor = User::factory()->tailor()->create(array_merge(['phone' => '+212612345678'], $user));
        TailorProfile::factory()->create(array_merge([
            'user_id' => $tailor->id,
            'slug' => 'atelier-stage4-'.$tailor->id,
            'shop_name' => 'Atelier Stage4 '.$tailor->id,
            'city' => 'Casablanca',
            'average_rating' => 0,
            'reviews_count' => 0,
        ], $profile));
        return $tailor->fresh('tailorProfile');
    }

    public function test_client_sends_request_tailor_notified_and_duplicate_pending_blocked(): void
    {
        $tailor = $this->makeTailor();
        $client = User::factory()->client()->create(['name' => 'Cliente Demande']);
        $slug = $tailor->tailorProfile->slug;

        $payload = [
            'first_name' => 'Cliente', 'last_name' => 'Demande', 'city' => 'Casablanca',
            'phone' => '+212600000000', 'desired_date' => now()->addDays(20)->toDateString(),
            'garment_type' => 'Caftan',
            'description' => 'Je souhaite un caftan brodé pour une cérémonie.',
            'measurements' => ['shoulders' => 44, 'chest' => 96, 'waist' => 80],
        ];
        $this->actingAs($client)->post(route('requests.store', $slug), $payload)->assertRedirect();
        $this->assertDatabaseHas('tailoring_requests', [
            'client_id' => $client->id, 'tailor_id' => $tailor->id, 'status' => 'pending',
        ]);
        $this->assertSame(1, $tailor->fresh()->unreadNotifications()->count());
        $data = $tailor->fresh()->notifications()->first()->data;
        $this->assertSame('request.received', $data['event']);
        $this->assertSame('requests.show', $data['action_route']);

        $this->actingAs($client)->post(route('requests.store', $slug), $payload)
            ->assertSessionHasErrors('description');
        $this->assertSame(1, TailoringRequest::count());

        // Short description + tailor/guest cannot send.
        $this->actingAs($client)->post(route('requests.store', $slug), [...$payload, 'description' => 'court'])
            ->assertSessionHasErrors('description');
        $this->actingAs($tailor)->post(route('requests.store', $slug), [
            'description' => 'Un tailleur ne peut pas demander.',
        ])->assertForbidden();
        auth()->logout();
        $this->post(route('requests.store', $slug), [
            'description' => 'Invité sans compte client.',
        ])->assertRedirect(route('login'));
    }

    public function test_request_lists_detail_accept_decline_and_notifications(): void
    {
        $tailor = $this->makeTailor();
        $client = User::factory()->client()->create(['name' => 'Client Liste', 'phone' => '+212698765432']);
        $other = User::factory()->client()->create();
        $request = TailoringRequest::factory()->create([
            'client_id' => $client->id, 'tailor_id' => $tailor->id,
            'first_name' => 'Client', 'last_name' => 'Liste',
            'description' => 'Djellaba en laine avec finitions main.', 'status' => 'pending',
        ]);

        $this->actingAs($client)->get(route('requests.index'))
            ->assertOk()->assertSee('Mes demandes')->assertSee('Djellaba en laine');
        $this->actingAs($tailor)->get(route('requests.index'))
            ->assertOk()->assertSee('Demandes reçues')->assertSee('Client Liste');
        $this->actingAs($client)->get(route('requests.show', $request))
            ->assertOk()->assertSee('https://wa.me/212612345678', false);
        $this->actingAs($other)->get(route('requests.show', $request))->assertForbidden();
        $this->actingAs($client)->patch(route('requests.update', $request), ['status' => 'accepted'])
            ->assertForbidden();

        $this->actingAs($tailor)->patch(route('requests.update', $request), ['status' => 'accepted'])
            ->assertRedirect(route('requests.show', $request));
        $this->assertDatabaseHas('tailoring_requests', ['id' => $request->id, 'status' => 'accepted']);
        $this->assertNotNull($request->fresh()->responded_at);
        $this->assertSame('request.accepted', $client->fresh()->notifications()->first()->data['event']);

        // Already answered: cannot respond again.
        $this->actingAs($tailor)->patch(route('requests.update', $request), ['status' => 'declined'])
            ->assertForbidden();
        $this->assertSame('accepted', $request->fresh()->status);

        $second = TailoringRequest::factory()->create([
            'client_id' => $client->id, 'tailor_id' => $tailor->id, 'status' => 'pending',
        ]);
        $this->actingAs($tailor)->patch(route('requests.update', $second), ['status' => 'declined'])
            ->assertRedirect(route('requests.show', $second));
        $this->assertContains('request.declined', $client->fresh()->notifications->map(fn ($n) => $n->data['event'])->all());
    }

    public function test_review_submission_uniqueness_cache_and_notification(): void
    {
        $tailor = $this->makeTailor();
        $client = User::factory()->client()->create(['name' => 'Cliente Avis']);
        $slug = $tailor->tailorProfile->slug;
        $deliver = function (User $c) use ($tailor) {
            $card = TailorClient::factory()->create(['tailor_id' => $tailor->id, 'linked_user_id' => $c->id]);
            Order::factory()->create(['tailor_id' => $tailor->id, 'tailor_client_id' => $card->id, 'status' => 'delivered']);
        };
        // No delivered order yet: review refused.
        $this->actingAs($client)->post(route('reviews.store', $slug), ['stars' => 5])
            ->assertSessionHasErrors('stars');
        $deliver($client);

        $this->actingAs($client)->post(route('reviews.store', $slug), [
            'stars' => 5, 'comment' => 'Travail impeccable.',
        ])->assertRedirect();
        $this->assertDatabaseHas('reviews', ['client_id' => $client->id, 'tailor_id' => $tailor->id, 'stars' => 5]);
        $profile = $tailor->tailorProfile->fresh();
        $this->assertSame(1, $profile->reviews_count);
        $this->assertEqualsWithDelta(5.0, (float) $profile->average_rating, 0.001);
        $this->assertSame('review.received', $tailor->fresh()->notifications()->first()->data['event']);

        // Resubmission edits the same verified review.
        $this->actingAs($client)->post(route('reviews.store', $slug), ['stars' => 5, 'comment' => 'Travail impeccable.'])
            ->assertRedirect();
        $this->assertSame(1, Review::count());
        $this->assertTrue(Review::first()->is_verified);

        $client2 = User::factory()->client()->create();
        $deliver($client2);
        $this->actingAs($client2)->post(route('reviews.store', $slug), ['stars' => 3])
            ->assertRedirect();
        $profile = $tailor->tailorProfile->fresh();
        $this->assertSame(2, $profile->reviews_count);
        $this->assertEqualsWithDelta(4.0, (float) $profile->average_rating, 0.001);

        $this->actingAs($tailor)->post(route('reviews.store', $slug), ['stars' => 5])->assertForbidden();
        auth()->logout();
        $this->post(route('reviews.store', $slug), ['stars' => 5])->assertRedirect(route('login'));
        $this->actingAs($client)->get(route('tailors.show', $slug))
            ->assertOk()->assertSee('Modifier mon avis')->assertSee('Travail impeccable.');
    }

    public function test_portfolio_upload_edit_delete_authorization_and_invalid_file(): void
    {
        Storage::fake('public');
        $tailor = $this->makeTailor();
        $otherTailor = $this->makeTailor();
        $client = User::factory()->client()->create();

        $this->actingAs($tailor)->post(route('portfolio.store'), [
            'image' => UploadedFile::fake()->image('caftan.jpg', 600, 800),
            'title' => 'Caftan Royal', 'caption' => 'Brodé main',
            'description' => 'Pièce de démonstration.', 'sort_order' => 2,
        ])->assertRedirect(route('portfolio.index'));
        $item = PortfolioItem::firstOrFail();
        $this->assertSame($tailor->id, $item->tailor_id);
        Storage::disk('public')->assertExists($item->image_path);

        $this->actingAs($tailor)->get(route('portfolio.index'))
            ->assertOk()->assertSee('Caftan Royal')->assertSee('Mes publications');

        $this->actingAs($tailor)->put(route('portfolio.update', $item), [
            'title' => 'Caftan Royal II', 'caption' => 'Nouvelle légende',
            'description' => 'Description mise à jour.', 'sort_order' => 1,
        ])->assertRedirect(route('portfolio.index'));
        $this->assertDatabaseHas('portfolio_items', ['id' => $item->id, 'title' => 'Caftan Royal II', 'sort_order' => 1]);

        $this->actingAs($otherTailor)->put(route('portfolio.update', $item), ['title' => 'Vol'])
            ->assertForbidden();
        $this->actingAs($otherTailor)->delete(route('portfolio.destroy', $item))->assertForbidden();
        $this->actingAs($client)->get(route('portfolio.index'))->assertForbidden();
        $this->actingAs($client)->post(route('portfolio.store'), [
            'image' => UploadedFile::fake()->image('x.jpg'),
        ])->assertForbidden();

        $this->actingAs($tailor)->post(route('portfolio.store'), [
            'image' => UploadedFile::fake()->create('evil.php', 10, 'application/x-php'),
        ])->assertSessionHasErrors('image');
        $this->assertSame(1, PortfolioItem::count());

        $path = $item->image_path;
        $this->actingAs($tailor)->delete(route('portfolio.destroy', $item))
            ->assertRedirect(route('portfolio.index'));
        $this->assertDatabaseMissing('portfolio_items', ['id' => $item->id]);
        Storage::disk('public')->assertMissing($path);

        // External demo item: row deletable, no disk deletion attempted.
        $external = PortfolioItem::factory()->create([
            'tailor_id' => $tailor->id, 'image_path' => 'https://example.test/demo.jpg', 'title' => 'Externe',
        ]);
        $this->actingAs($tailor)->delete(route('portfolio.destroy', $external))
            ->assertRedirect(route('portfolio.index'));
        $this->assertDatabaseMissing('portfolio_items', ['id' => $external->id]);
    }

    public function test_client_profile_and_measurements_real_persistence(): void
    {
        $client = User::factory()->client()->create(['name' => 'Ancien Nom']);
        $tailor = $this->makeTailor();

        $this->actingAs($tailor)->get(route('client.profile'))->assertForbidden();

        $this->actingAs($client)->put(route('client.profile.update'), [
            'name' => 'Nouveau Nom', 'email' => $client->email, 'phone' => '+212611111111',
            'address' => 'Rue Test, Casablanca', 'gender' => 'female',
        ])->assertRedirect(route('client.profile'));
        $this->assertDatabaseHas('users', ['id' => $client->id, 'name' => 'Nouveau Nom']);
        $this->assertDatabaseHas('client_profiles', ['user_id' => $client->id, 'address' => 'Rue Test, Casablanca']);

        $this->actingAs($client)->put(route('measurements.update'), [
            'shoulders' => 42, 'chest' => 96.5, 'waist' => 78, 'hips' => 102,
            'sleeve' => 60, 'neck' => 36, 'length' => 145, 'notes' => 'Coupe ajustée.',
        ])->assertRedirect(route('client.profile'));
        $this->assertDatabaseHas('measurements', ['client_id' => $client->id, 'notes' => 'Coupe ajustée.']);
        $this->assertEqualsWithDelta(96.5, (float) Measurement::first()->chest, 0.001);

        // Update in place, still one row.
        $this->actingAs($client)->put(route('measurements.update'), ['chest' => 98, 'notes' => 'Mise à jour.']);
        $this->assertSame(1, Measurement::count());
        $this->assertEqualsWithDelta(98.0, (float) Measurement::first()->chest, 0.001);

        $this->actingAs($client)->put(route('measurements.update'), ['chest' => 500])
            ->assertSessionHasErrors('chest');
        $this->actingAs($client)->get(route('client.profile'))
            ->assertOk()->assertSee('Nouveau Nom')->assertSee('Mes mesures')->assertSee('Mise à jour.');
    }

    public function test_marketplace_pages_render_arabic_rtl_and_english_and_login_redirect(): void
    {
        $tailor = $this->makeTailor();
        $client = User::factory()->client()->create();

        $this->actingAs($client)->withSession(['locale' => 'ar'])->get(route('requests.index'))
            ->assertOk()->assertSee('dir="rtl"', false)->assertSee('طلباتي');
        $tailor->update(['locale' => 'en']);
        $this->actingAs($tailor)->withSession(['locale' => 'en'])->get(route('portfolio.index'))
            ->assertOk()->assertSee('My publications');
        $this->actingAs($client)->withSession(['locale' => 'en'])->get(route('client.profile'))
            ->assertOk()->assertSee('My measurements');

        auth()->logout();
        $this->post(route('login'), [
            'identifier' => $client->email, 'password' => 'password',
        ])->assertRedirect(route('tailors.index'));
    }
}
