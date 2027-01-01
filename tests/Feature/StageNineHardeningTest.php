<?php
namespace Tests\Feature;
use App\Models\Order;
use App\Models\PortfolioItem;
use App\Models\Review;
use App\Models\TailorClient;
use App\Models\TailorProfile;
use App\Models\TailoringRequest;
use App\Models\User;
use App\Support\PublicUploads;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Stage 9 hardening: security headers, throttling, XSS/SQLi/LIKE escaping,
 * mass-assignment, guest/role/ownership matrices, upload-deletion guard,
 * and accessibility landmarks. Complements the per-stage feature tests.
 */
class StageNineHardeningTest extends TestCase
{
    use RefreshDatabase;

    private function tailor(array $over = []): User
    {
        $user = User::factory()->tailor()->create(array_merge(['locale' => 'fr'], $over));
        TailorProfile::factory()->create(['user_id' => $user->id]);
        return $user;
    }
    private function client(array $over = []): User
    {
        return User::factory()->create(array_merge(['role' => 'client', 'locale' => 'fr'], $over));
    }

    public function test_security_headers_and_noindex_on_public_and_auth_pages(): void
    {
        foreach (['/', '/login', '/tailors', '/track'] as $url) {
            $this->get($url)->assertOk()
                ->assertHeader('X-Content-Type-Options', 'nosniff')
                ->assertHeader('X-Frame-Options', 'DENY')
                ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
                ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
                ->assertHeader('Content-Security-Policy', "frame-ancestors 'none'; base-uri 'self'; form-action 'self'; object-src 'none'");
        }
    }

    public function test_accessibility_landmarks_skip_link_and_csrf_tokens(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('name="viewport"', false)
            ->assertSee('href="#main-content"', false)
            ->assertSee('id="main-content"', false)
            ->assertSee(__('app.skip_to_content'));
        $this->get('/login')->assertOk()->assertSee('name="_token"', false);
        $this->post('/locale', ['locale' => 'ar']);
        $this->get('/')->assertOk()->assertSee('lang="ar" dir="rtl"', false)
            ->assertSee(__('app.skip_to_content', [], 'ar'));
    }

    public function test_locale_and_theme_endpoints_are_rate_limited(): void
    {
        for ($i = 0; $i < 30; $i++) {
            $this->post('/locale', ['locale' => 'fr'])->assertRedirect();
        }
        $this->post('/locale', ['locale' => 'fr'])->assertStatus(429);
    }

    public function test_login_locks_after_repeated_failures(): void
    {
        User::factory()->create(['email' => 'lock@test.example', 'password' => bcrypt('correct-password')]);
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['identifier' => 'lock@test.example', 'password' => 'wrong'])
                ->assertSessionHasErrors('identifier');
        }
        $this->post('/login', ['identifier' => 'lock@test.example', 'password' => 'correct-password'])
            ->assertSessionHasErrors('identifier');
        $this->assertGuest();
    }

    public function test_user_content_is_escaped_everywhere_it_renders(): void
    {
        $payload = '<script>alert(1)</script>';
        $tailor = $this->tailor(['name' => $payload]);
        $tailor->tailorProfile->update(['shop_name' => $payload, 'bio' => $payload]);
        $client = $this->client();
        Review::factory()->create(['client_id' => $client->id, 'tailor_id' => $tailor->id, 'comment' => $payload]);
        $slug = $tailor->tailorProfile->slug;
        $this->get(route('tailors.show', $slug))->assertOk()
            ->assertDontSee($payload, false)->assertSee(e($payload), false);
        $this->get(route('tailors.index'))->assertOk()->assertDontSee($payload, false);

        $request = TailoringRequest::factory()->create([
            'client_id' => $client->id, 'tailor_id' => $tailor->id, 'description' => $payload,
        ]);
        $this->actingAs($tailor)->get(route('requests.show', $request))->assertOk()
            ->assertDontSee($payload, false)->assertSee(e($payload), false);

        $card = TailorClient::factory()->create(['tailor_id' => $tailor->id, 'name' => $payload]);
        $order = Order::factory()->create([
            'tailor_id' => $tailor->id, 'tailor_client_id' => $card->id, 'clothing_type' => $payload,
        ]);
        $this->actingAs($tailor)->get(route('orders.show', $order))->assertOk()
            ->assertDontSee($payload, false);
        $this->get(route('tracking.show', ['code' => $order->tracking_code]))->assertOk()
            ->assertDontSee($payload, false);
    }

    public function test_search_is_not_sql_injectable_and_like_wildcards_match_literally(): void
    {
        $tailor = $this->tailor();
        TailorClient::factory()->create(['tailor_id' => $tailor->id, 'name' => '100% Cotton Client']);
        TailorClient::factory()->create(['tailor_id' => $tailor->id, 'name' => 'Plain Client']);
        // Bare % must not match everything; it matches the literal percent only.
        $this->actingAs($tailor)->get(route('clients.index', ['q' => '%']))->assertOk()
            ->assertSee('100% Cotton Client')->assertDontSee('Plain Client');
        $this->actingAs($tailor)->get(route('clients.index', ['q' => "' OR '1'='1"]))->assertOk()
            ->assertDontSee('Plain Client')->assertDontSee('100% Cotton Client');
        $this->get(route('tailors.search', ['q' => "' OR '1'='1"]))->assertOk()
            ->assertDontSee($tailor->tailorProfile->shop_name);
        $this->actingAs($tailor)->get(route('orders.index', ['q' => '_']))->assertOk();
    }

    public function test_mass_assignment_cannot_change_role_owner_or_balance(): void
    {
        $client = $this->client();
        $this->actingAs($client)->put(route('profile.update'), [
            'name' => 'Still Client', 'email' => $client->email, 'role' => 'tailor',
            'username' => 'hacked', 'locale' => 'en',
        ])->assertRedirect();
        $client->refresh();
        $this->assertSame('client', $client->role);
        $this->assertNull($client->username);

        $tailor = $this->tailor(); $other = $this->tailor();
        $card = TailorClient::factory()->create(['tailor_id' => $tailor->id]);
        $this->actingAs($tailor)->post(route('orders.store'), [
            'tailor_client_id' => $card->id, 'clothing_type' => 'Caftan', 'status' => 'pending',
            'price' => 1000, 'advance_payment' => 400, 'delivery_date' => now()->addDays(5)->toDateString(),
            'tailor_id' => $other->id, 'balance' => 0, 'order_code' => 'KHY-9999',
            'tracking_code' => 'TRK-9999-HACKED',
        ])->assertRedirect();
        $order = Order::firstOrFail();
        $this->assertSame($tailor->id, $order->tailor_id);
        $this->assertSame('600.00', (string) $order->balance);
        $this->assertNotSame('KHY-9999', $order->order_code);
        $this->assertNotSame('TRK-9999-HACKED', $order->tracking_code);
    }

    public function test_guests_are_redirected_from_every_authenticated_area(): void
    {
        foreach (['dashboard', 'clients.index', 'orders.index', 'portfolio.index', 'requests.index',
                  'notifications.index', 'settings.index', 'client.profile', 'client.orders.index'] as $name) {
            $this->get(route($name))->assertRedirect(route('login'));
        }
    }

    public function test_wrong_role_and_other_owner_are_forbidden_across_areas(): void
    {
        $tailor = $this->tailor(); $other = $this->tailor(); $client = $this->client();
        $card = TailorClient::factory()->create(['tailor_id' => $tailor->id]);
        $order = Order::factory()->create(['tailor_id' => $tailor->id, 'tailor_client_id' => $card->id]);
        $item = PortfolioItem::factory()->create(['tailor_id' => $tailor->id]);
        $request = TailoringRequest::factory()->create(['client_id' => $client->id, 'tailor_id' => $tailor->id]);

        // Another tailor owns none of these.
        $this->actingAs($other)->get(route('clients.show', $card))->assertForbidden();
        $this->actingAs($other)->get(route('clients.edit', $card))->assertForbidden();
        $this->actingAs($other)->get(route('orders.show', $order))->assertForbidden();
        $this->actingAs($other)->get(route('orders.edit', $order))->assertForbidden();
        $this->actingAs($other)->delete(route('orders.destroy', $order))->assertForbidden();
        $this->actingAs($other)->delete(route('portfolio.destroy', $item))->assertForbidden();
        $this->actingAs($other)->patch(route('requests.update', $request), ['status' => 'accepted'])
            ->assertForbidden();
        $this->assertSame('pending', $request->fresh()->status);
        $this->assertDatabaseHas('orders', ['id' => $order->id]);
        $this->assertDatabaseHas('portfolio_items', ['id' => $item->id]);

        // Clients cannot enter workshop areas; tailors cannot use client areas.
        foreach (['dashboard', 'clients.index', 'orders.index', 'portfolio.index'] as $name) {
            $this->actingAs($client)->get(route($name))->assertForbidden();
        }
        foreach (['client.profile', 'client.orders.index'] as $name) {
            $this->actingAs($tailor)->get(route($name))->assertForbidden();
        }
        // Unlinked client cannot read the order through the client area.
        $this->actingAs($client)->get(route('client.orders.show', $order))->assertForbidden();
    }

    public function test_upload_deletion_only_unlinks_app_owned_paths(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('portfolio/1/owned.jpg', 'x');
        Storage::disk('public')->put('avatars/owned.jpg', 'x');
        Storage::disk('public')->put('images/brand.svg', 'x');
        Storage::disk('public')->put('secret.txt', 'x');

        PublicUploads::deleteIfOwned('portfolio/1/owned.jpg');
        PublicUploads::deleteIfOwned('avatars/owned.jpg');
        PublicUploads::deleteIfOwned('images/brand.svg');
        PublicUploads::deleteIfOwned('../secret.txt');
        PublicUploads::deleteIfOwned('portfolio/../../secret.txt');
        PublicUploads::deleteIfOwned('https://example.com/x.jpg');
        PublicUploads::deleteIfOwned(null);

        Storage::disk('public')->assertMissing('portfolio/1/owned.jpg');
        Storage::disk('public')->assertMissing('avatars/owned.jpg');
        Storage::disk('public')->assertExists('images/brand.svg');
        Storage::disk('public')->assertExists('secret.txt');
    }

    public function test_executable_and_oversized_uploads_are_rejected(): void
    {
        $tailor = $this->tailor();
        $php = \Illuminate\Http\UploadedFile::fake()->createWithContent('shell.php', '<?php echo 1;');
        $this->actingAs($tailor)->post(route('portfolio.store'), ['image' => $php])
            ->assertSessionHasErrors('image');
        $double = \Illuminate\Http\UploadedFile::fake()->createWithContent('photo.jpg.php', '<?php echo 1;');
        $this->actingAs($tailor)->post(route('portfolio.store'), ['image' => $double])
            ->assertSessionHasErrors('image');
        $huge = \Illuminate\Http\UploadedFile::fake()->image('huge.jpg')->size(5000);
        $this->actingAs($tailor)->post(route('portfolio.store'), ['image' => $huge])
            ->assertSessionHasErrors('image');
        $this->assertDatabaseCount('portfolio_items', 0);
    }
}
