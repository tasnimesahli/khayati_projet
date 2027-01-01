<?php
namespace Tests\Feature;
use App\Models\Order;
use App\Models\TailorClient;
use App\Models\TailoringRequest;
use App\Models\User;
use App\Services\CodeSequenceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class StageFiveWorkshopTest extends TestCase
{
    use RefreshDatabase;

    private function tailor(): User { return User::factory()->tailor()->create(['locale' => 'fr']); }
    private function client(): User { return User::factory()->create(['role' => 'client', 'locale' => 'fr']); }
    private function orderPayload(TailorClient $card, array $over = []): array
    {
        return array_merge([
            'tailor_client_id' => $card->id, 'clothing_type' => 'Caftan',
            'description' => 'Broderie dorée', 'client_comment' => 'Essayage vendredi',
            'status' => 'pending', 'price' => 1800, 'advance_payment' => 600,
            'delivery_date' => now()->addDays(10)->toDateString(),
        ], $over);
    }

    public function test_dashboard_stats_recent_and_role_guards(): void
    {
        $tailor = $this->tailor();
        $card = TailorClient::factory()->create(['tailor_id' => $tailor->id]);
        Order::factory()->create(['tailor_id' => $tailor->id, 'tailor_client_id' => $card->id, 'status' => 'in_progress', 'price' => 1000, 'advance_payment' => 250]);
        Order::factory()->create(['tailor_id' => $tailor->id, 'tailor_client_id' => $card->id, 'status' => 'completed', 'price' => 2000, 'advance_payment' => 2000]);
        TailoringRequest::factory()->create(['tailor_id' => $tailor->id, 'status' => 'pending']);
        $this->actingAs($tailor)->get(route('dashboard'))->assertOk()
            ->assertSee('Tableau de bord')->assertSee('3,000.00')->assertSee('750.00');
        $this->actingAs($this->client())->get(route('dashboard'))->assertForbidden();
        $this->actingAs($this->client())->get(route('clients.index'))->assertForbidden();
        $this->actingAs($this->client())->get(route('orders.index'))->assertForbidden();
    }

    public function test_login_lands_tailor_on_dashboard_and_client_on_requests(): void
    {
        $tailor = User::factory()->tailor()->create(['email' => 't5@test.example', 'password' => bcrypt('password123')]);
        $this->post('/login', ['identifier' => 't5@test.example', 'password' => 'password123'])
            ->assertRedirect(route('dashboard'));
        $this->post('/logout');
        $client = User::factory()->create(['role' => 'client', 'email' => 'c5@test.example', 'password' => bcrypt('password123')]);
        $this->post('/login', ['identifier' => 'c5@test.example', 'password' => 'password123'])
            ->assertRedirect(route('requests.index'));
    }

    public function test_crm_crud_search_ownership_and_delete_cascade(): void
    {
        $tailor = $this->tailor(); $other = $this->tailor();
        $this->actingAs($tailor)->post(route('clients.store'), [
            'name' => 'Nadia Atelier', 'phone' => '+212600000001', 'email' => 'nadia-card@test.example',
            'gender' => 'female', 'chest' => '92cm', 'waist' => '74', 'total_length' => '145',
        ])->assertRedirect();
        $card = TailorClient::where('name', 'Nadia Atelier')->firstOrFail();
        $this->assertSame('92cm', $card->chest);
        $this->actingAs($tailor)->get(route('clients.index', ['q' => 'Nadia']))->assertOk()->assertSee('Nadia Atelier');
        $this->actingAs($tailor)->get(route('clients.index', ['q' => 'absent']))->assertOk()->assertDontSee('Nadia Atelier');
        $this->actingAs($other)->get(route('clients.show', $card))->assertForbidden();
        $this->actingAs($other)->put(route('clients.update', $card), ['name' => 'Hack'])->assertForbidden();
        $this->actingAs($tailor)->put(route('clients.update', $card), ['name' => 'Nadia B.', 'chest' => '93'])
            ->assertRedirect(route('clients.show', $card));
        $this->assertSame('93', $card->fresh()->chest);
        $order = Order::factory()->create(['tailor_id' => $tailor->id, 'tailor_client_id' => $card->id]);
        $this->actingAs($tailor)->get(route('clients.show', $card))->assertOk()->assertSee($order->order_code);
        $this->actingAs($tailor)->delete(route('clients.destroy', $card))->assertRedirect(route('clients.index'));
        $this->assertDatabaseMissing('tailor_clients', ['id' => $card->id]);
        $this->assertDatabaseMissing('orders', ['id' => $order->id]);
    }

    public function test_manual_link_by_exact_email_confirmation_and_unlink(): void
    {
        $tailor = $this->tailor();
        $account = $this->client(); $account->update(['email' => 'linked@test.example']);
        $card = TailorClient::factory()->create(['tailor_id' => $tailor->id]);
        // No confirmation -> validation error, no link.
        $this->actingAs($tailor)->post(route('clients.link', $card), ['email' => 'linked@test.example'])
            ->assertSessionHasErrors('confirm_link');
        $this->assertNull($card->fresh()->linked_user_id);
        // Unknown email -> error.
        $this->actingAs($tailor)->post(route('clients.link', $card), ['email' => 'nobody@test.example', 'confirm_link' => '1'])
            ->assertSessionHasErrors('email');
        // Tailor account email cannot link (client accounts only).
        $this->actingAs($tailor)->post(route('clients.link', $card), ['email' => $tailor->email, 'confirm_link' => '1'])
            ->assertSessionHasErrors('email');
        $this->actingAs($tailor)->post(route('clients.link', $card), ['email' => 'LINKED@test.example', 'confirm_link' => '1'])
            ->assertSessionHas('status');
        $this->assertSame($account->id, $card->fresh()->linked_user_id);
        // Duplicate link for same tailor rejected.
        $card2 = TailorClient::factory()->create(['tailor_id' => $tailor->id]);
        $this->actingAs($tailor)->post(route('clients.link', $card2), ['email' => 'linked@test.example', 'confirm_link' => '1'])
            ->assertSessionHasErrors('email');
        $this->actingAs($tailor)->delete(route('clients.unlink', $card))->assertSessionHas('status');
        $this->assertNull($card->fresh()->linked_user_id);
    }

    public function test_order_create_codes_snapshot_balance_history_and_preview(): void
    {
        $tailor = $this->tailor();
        $card = TailorClient::factory()->create(['tailor_id' => $tailor->id, 'chest' => '92cm', 'waist' => '74']);
        $preview = app(CodeSequenceService::class)->previewOrderCode();
        $this->actingAs($tailor)->get(route('orders.create'))->assertOk()->assertSee($preview);
        $this->actingAs($tailor)->post(route('orders.store'), $this->orderPayload($card))->assertRedirect();
        $order = Order::firstOrFail();
        $this->assertSame($preview, $order->order_code);
        $this->assertMatchesRegularExpression('/^TRK-\d{4}-[A-Z0-9]{6}$/', $order->tracking_code);
        $this->assertSame('1200.00', (string) $order->balance);
        $this->assertStringContainsString('92cm', $order->measurements_snapshot);
        $this->assertDatabaseHas('order_status_history', ['order_id' => $order->id, 'from_status' => null, 'to_status' => 'pending']);
        // Second order gets next never-reused code even after deleting first.
        $firstCode = $order->order_code;
        $this->actingAs($tailor)->delete(route('orders.destroy', $order));
        $this->actingAs($tailor)->post(route('orders.store'), $this->orderPayload($card));
        $this->assertNotSame($firstCode, Order::firstOrFail()->order_code);
        // Advance > price rejected; other tailor's client rejected.
        $this->actingAs($tailor)->post(route('orders.store'), $this->orderPayload($card, ['advance_payment' => 9999]))
            ->assertSessionHasErrors('advance_payment');
        $foreign = TailorClient::factory()->create();
        $this->actingAs($tailor)->post(route('orders.store'), $this->orderPayload($foreign))
            ->assertSessionHasErrors('tailor_client_id');
    }

    public function test_order_filters_status_history_delivered_and_unauthorized(): void
    {
        $tailor = $this->tailor(); $other = $this->tailor();
        $card = TailorClient::factory()->create(['tailor_id' => $tailor->id, 'name' => 'Filter Client']);
        $this->actingAs($tailor)->post(route('orders.store'), $this->orderPayload($card));
        $order = Order::firstOrFail();
        $this->actingAs($tailor)->get(route('orders.index', ['q' => 'Filter']))->assertOk()->assertSee($order->order_code);
        $this->actingAs($tailor)->get(route('orders.index', ['status' => 'completed']))->assertOk()->assertDontSee($order->order_code);
        $this->actingAs($other)->get(route('orders.show', $order))->assertForbidden();
        $this->actingAs($other)->put(route('orders.update', $order), $this->orderPayload($card))->assertForbidden();
        // Forward then correction back: both recorded.
        $this->actingAs($tailor)->put(route('orders.update', $order), $this->orderPayload($card, ['status' => 'delivered']));
        $order->refresh();
        $this->assertNotNull($order->delivered_at);
        $this->actingAs($tailor)->put(route('orders.update', $order), $this->orderPayload($card, ['status' => 'in_progress']));
        $order->refresh();
        $this->assertNull($order->delivered_at);
        $this->assertSame(['pending', 'delivered', 'in_progress'],
            $order->statusHistory()->pluck('to_status')->all());
    }

    public function test_order_notifications_only_linked_client_and_deduplicated(): void
    {
        $tailor = $this->tailor();
        $linked = $this->client();
        $card = TailorClient::factory()->create(['tailor_id' => $tailor->id, 'linked_user_id' => $linked->id]);
        $unlinkedCard = TailorClient::factory()->create(['tailor_id' => $tailor->id, 'linked_user_id' => null]);
        $this->actingAs($tailor)->post(route('orders.store'), $this->orderPayload($unlinkedCard));
        $this->assertSame(0, $linked->notifications()->count());
        $this->actingAs($tailor)->post(route('orders.store'), $this->orderPayload($card));
        $order = Order::where('tailor_client_id', $card->id)->firstOrFail();
        $this->assertSame(1, $linked->notifications()->count());
        $this->assertSame('order.updated', $linked->notifications()->first()->data['event']);
        // Status + price change in one action -> single ready notification.
        $this->actingAs($tailor)->put(route('orders.update', $order),
            $this->orderPayload($card, ['status' => 'completed', 'price' => 2000]));
        $this->assertSame(2, $linked->notifications()->count());
        $latest = $linked->notifications()->get()->firstWhere('data.event', 'order.ready');
        $this->assertSame('order.ready', $latest->data['event']);
        $this->assertSame('client.orders.show', $latest->data['action_route']);
        // Important update without status change -> order.updated.
        $this->actingAs($tailor)->put(route('orders.update', $order),
            $this->orderPayload($card, ['status' => 'completed', 'price' => 2000, 'client_comment' => 'Prête demain']));
        $this->assertSame(3, $linked->notifications()->count());
        $this->assertSame(2, $linked->notifications()->get()->where('data.event', 'order.updated')->count());
        // No-change update -> no notification. Tailor never self-notified.
        $this->actingAs($tailor)->put(route('orders.update', $order),
            $this->orderPayload($card, ['status' => 'completed', 'price' => 2000, 'client_comment' => 'Prête demain']));
        $this->assertSame(3, $linked->notifications()->count());
        $this->assertSame(0, $tailor->notifications()->count());
        // Client read-only order views; other client forbidden.
        $this->actingAs($linked)->get(route('client.orders.index'))->assertOk()->assertSee($order->order_code);
        $this->actingAs($linked)->get(route('client.orders.show', $order))->assertOk()->assertSee('Caftan');
        $this->actingAs($this->client())->get(route('client.orders.show', $order))->assertForbidden();
        // Notification click lands on client order detail.
        $notification = $linked->notifications()->first();
        $this->actingAs($linked)->post(route('notifications.read', $notification))
            ->assertRedirect(route('client.orders.show', $order));
    }

    public function test_workshop_pages_arabic_rtl_and_english(): void
    {
        $tailor = $this->tailor();
        $card = TailorClient::factory()->create(['tailor_id' => $tailor->id]);
        Order::factory()->create(['tailor_id' => $tailor->id, 'tailor_client_id' => $card->id]);
        $this->actingAs($tailor)->withSession(['locale' => 'ar'])->get(route('dashboard'))
            ->assertOk()->assertSee('dir="rtl"', false)->assertSee('لوحة تحكم الورشة');
        $this->actingAs($tailor)->withSession(['locale' => 'ar'])->get(route('orders.index'))
            ->assertOk()->assertSee('الطلبات الخاصة');
        $this->actingAs($tailor)->withSession(['locale' => 'en'])->get(route('clients.index'))
            ->assertOk()->assertSee('Client cards');
    }
}
