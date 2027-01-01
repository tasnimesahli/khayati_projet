<?php
namespace Tests\Feature;

use App\Models\Measurement;
use App\Models\Order;
use App\Models\Review;
use App\Models\TailorClient;
use App\Models\TailoringRequest;
use App\Models\User;
use App\Notifications\TailoringRequestReceived;
use App\Services\CodeSequenceService;
use Database\Seeders\KhayatiSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StageOneDatabaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_union_schema_tables_exist(): void
    {
        foreach (['users', 'tailor_profiles', 'client_profiles', 'measurements', 'tailor_clients',
                  'orders', 'order_status_history', 'tailoring_requests', 'reviews',
                  'portfolio_items', 'code_sequences', 'notifications', 'legacy_import_map',
                  'password_reset_tokens', 'sessions', 'cache', 'jobs'] as $table) {
            $this->assertTrue(\Schema::hasTable($table), $table);
        }
        $this->assertTrue(\Schema::hasColumns('users', ['username', 'phone', 'role', 'avatar_path', 'locale', 'theme']));
        $this->assertTrue(\Schema::hasColumn('tailoring_requests', 'ai_image_path'));
        $this->assertTrue(\Schema::hasColumn('orders', 'balance'));
    }

    public function test_roles_relationships_and_french_default(): void
    {
        $tailor = User::factory()->tailor()->create();
        $tailor->tailorProfile()->create(['slug' => 'atelier-test', 'city' => 'Casablanca']);
        $client = User::factory()->client()->create(['username' => 'should-be-cleared']);
        $client->clientProfile()->create(['gender' => 'female']);
        Measurement::create(['client_id' => $client->id, 'chest' => 96, 'shoulders' => 44, 'sleeve' => 62]);

        $this->assertSame('fr', $tailor->locale);
        $this->assertNull($client->fresh()->username);
        $this->assertSame('Casablanca', $tailor->tailorProfile->city);
        $this->assertEquals(96, $client->measurements->chest);
        $this->assertCount(1, User::tailors()->get());
    }

    public function test_unique_email_and_username(): void
    {
        User::factory()->tailor()->create(['email' => 'a@khayati.ma', 'username' => 'atelier-a']);
        $this->expectException(QueryException::class);
        User::factory()->tailor()->create(['email' => 'b@khayati.ma', 'username' => 'atelier-a']);
    }

    public function test_order_balance_is_generated_and_money_rules_enforced(): void
    {
        $order = Order::factory()->create(['price' => 1800, 'advance_payment' => 600]);
        $this->assertEquals(1200, $order->fresh()->balance);

        $this->expectException(\InvalidArgumentException::class);
        Order::factory()->create(['price' => 100, 'advance_payment' => 200]);
    }

    public function test_order_delivered_at_is_maintained(): void
    {
        $order = Order::factory()->create(['status' => 'delivered']);
        $this->assertNotNull($order->fresh()->delivered_at);
        $order->update(['status' => 'in_progress']);
        $this->assertNull($order->fresh()->delivered_at);
    }

    public function test_code_sequences_are_atomic_and_never_reused(): void
    {
        $service = app(CodeSequenceService::class);
        $this->assertSame('KHY-0001', $service->previewOrderCode());
        $this->assertSame('KHY-0001', $service->previewOrderCode(), 'preview must not consume');
        $first = $service->generateOrderCodes();
        $second = $service->generateOrderCodes();
        $this->assertSame('KHY-0001', $first['order_code']);
        $this->assertSame('KHY-0002', $second['order_code']);
        $this->assertMatchesRegularExpression('/^TRK-0001-[A-Z0-9]{6}$/', $first['tracking_code']);
    }

    public function test_review_stars_guard_and_crm_text_measurements_preserved(): void
    {
        $crm = TailorClient::factory()->create(['chest' => '92cm', 'waist' => '74 environ']);
        $this->assertSame('92cm', $crm->fresh()->chest);
        $this->assertStringContainsString('92cm', $crm->measurementsSnapshot());

        $this->expectException(\InvalidArgumentException::class);
        Review::factory()->create(['stars' => 9]);
    }

    public function test_in_app_notification_read_unread_lifecycle(): void
    {
        $tailor = User::factory()->tailor()->create();
        $client = User::factory()->client()->create();
        $request = TailoringRequest::factory()->create(['client_id' => $client->id, 'tailor_id' => $tailor->id]);

        $tailor->notify(new TailoringRequestReceived(
            params: ['client_name' => $client->name],
            related: ['type' => 'tailoring_request', 'id' => $request->id],
            actionRoute: 'requests.received',
            actorId: $client->id,
        ));

        $this->assertSame(1, $tailor->unreadNotifications()->count());
        $notification = $tailor->notifications()->first();
        $this->assertSame('request.received', $notification->data['event']);
        $this->assertSame('notifications.request.received.title', $notification->data['title_key']);
        $notification->markAsRead();
        $this->assertSame(0, $tailor->fresh()->unreadNotifications()->count());
    }

    public function test_khayati_seeder_is_idempotent(): void
    {
        $this->seed(KhayatiSeeder::class);
        $counts = [User::count(), Order::count(), TailorClient::count()];
        $this->seed(KhayatiSeeder::class);
        $this->assertSame($counts, [User::count(), Order::count(), TailorClient::count()]);
        $this->assertSame(10, User::tailors()->count());
        $this->assertSame(15, User::clients()->count());
        $this->assertEquals(1200, Order::where('order_code', 'KHY-1001')->first()->balance);
    }
}
