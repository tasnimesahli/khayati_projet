<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\TailorClient;
use App\Models\TailorProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StageSixTrackingTest extends TestCase
{
    use RefreshDatabase;

    private function makeOrder(string $trackingCode = 'TRK-1001-DEMO01', array $overrides = []): Order
    {
        $tailor = User::factory()->tailor()->create([
            'name' => 'Yasmine Tailor',
            'email' => 'tailor-secret@test.example',
            'phone' => '+212 612-345678',
            'locale' => 'fr',
        ]);
        TailorProfile::factory()->create([
            'user_id' => $tailor->id,
            'slug' => 'atelier-yasmine',
            'shop_name' => 'Atelier Yasmine',
            'city' => 'Casablanca',
            'specialty' => 'Caftan',
        ]);
        $card = TailorClient::factory()->create([
            'tailor_id' => $tailor->id,
            'name' => 'Private Client Name',
            'email' => 'private-client@test.example',
            'phone' => '+212699999999',
            'address' => '12 Private Street, Secret District',
            'chest' => 'PRIVATE-MEASURE-92',
        ]);

        $order = Order::factory()->create(array_merge([
            'tailor_id' => $tailor->id,
            'tailor_client_id' => $card->id,
            'order_code' => 'KHY-1001',
            'tracking_code' => $trackingCode,
            'clothing_type' => 'Caftan brodé',
            'description' => 'Broderie dorée sur velours.',
            'measurements_snapshot' => 'Chest: PRIVATE-MEASURE-92',
            'status' => 'in_progress',
            'client_comment' => 'La coupe est terminée.',
            'price' => 1800,
            'advance_payment' => 600,
            'currency' => 'MAD',
            'delivery_date' => now()->addDays(10)->toDateString(),
        ], $overrides));

        OrderStatusHistory::create([
            'order_id' => $order->id, 'from_status' => null, 'to_status' => 'pending',
            'changed_by_user_id' => $tailor->id, 'created_at' => now()->subDays(3),
        ]);
        OrderStatusHistory::create([
            'order_id' => $order->id, 'from_status' => 'pending', 'to_status' => 'in_progress',
            'changed_by_user_id' => $tailor->id, 'created_at' => now()->subDay(),
        ]);

        return $order;
    }

    public function test_public_tracking_page_form_navbar_and_landing_entry(): void
    {
        $this->get(route('tracking.show'))
            ->assertOk()
            ->assertSee('Suivre ma commande')
            ->assertSee('name="code"', false)
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');

        $this->get(route('home'))
            ->assertOk()
            ->assertSee(route('tracking.show'), false)
            ->assertSee('id="home-tracking-code"', false)
            ->assertSee('Suivre une commande');
    }

    public function test_new_code_lookup_normalizes_case_and_spaces_and_shows_public_details(): void
    {
        $this->makeOrder();

        $this->get(route('tracking.show', ['code' => ' trk-1001 - demo01 ']))
            ->assertOk()
            ->assertSee('Caftan brodé')
            ->assertSee('Broderie dorée sur velours.')
            ->assertSee('La coupe est terminée.')
            ->assertSee('En cours')
            ->assertSee('En attente')
            ->assertSee('Historique des statuts')
            ->assertSee('1.800,00')
            ->assertSee('600,00')
            ->assertSee('1.200,00')
            ->assertSee('Atelier Yasmine')
            ->assertSee('Casablanca')
            ->assertSee('https://wa.me/212612345678', false)
            ->assertSee('tel:+212612345678', false)
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function test_legacy_code_still_works(): void
    {
        $this->makeOrder('TRK-1001');

        $this->get(route('tracking.show', ['code' => 'trk-1001']))
            ->assertOk()
            ->assertSee('Caftan brodé')
            ->assertDontSee('Aucune commande ne correspond');
    }

    public function test_tracking_page_never_exposes_private_client_or_tailor_data(): void
    {
        $this->makeOrder();

        $this->get(route('tracking.show', ['code' => 'TRK-1001-DEMO01']))
            ->assertOk()
            ->assertDontSee('Private Client Name')
            ->assertDontSee('private-client@test.example')
            ->assertDontSee('+212699999999')
            ->assertDontSee('12 Private Street')
            ->assertDontSee('PRIVATE-MEASURE-92')
            ->assertDontSee('tailor-secret@test.example')
            ->assertDontSee('+212 612-345678');
    }

    public function test_unknown_and_malformed_codes_get_same_generic_message(): void
    {
        $this->makeOrder();

        foreach (['TRK-9999-ZZZZZZ', 'not-a-code', 'TRK-12'] as $code) {
            $this->get(route('tracking.show', ['code' => $code]))
                ->assertOk()
                ->assertSee('Aucune commande ne correspond à ce code.')
                ->assertDontSee('Caftan brodé')
                ->assertDontSee('Atelier Yasmine');
        }
    }

    public function test_tracking_lookups_are_rate_limited_per_ip_and_code(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->get(route('tracking.show', ['code' => 'TRK-9999-ZZZZZZ']))->assertOk();
        }

        $this->get(route('tracking.show', ['code' => 'TRK-9999-ZZZZZZ']))
            ->assertStatus(429)
            ->assertSee('Trop de tentatives');

        // A different code from the same IP is a different bucket.
        $this->get(route('tracking.show', ['code' => 'TRK-8888-YYYYYY']))->assertOk();
    }

    public function test_tracking_page_arabic_rtl_and_english(): void
    {
        $this->makeOrder();

        $this->withSession(['locale' => 'ar'])
            ->get(route('tracking.show', ['code' => 'TRK-1001-DEMO01']))
            ->assertOk()
            ->assertSee('dir="rtl"', false)
            ->assertSee('تتبع طلبي')
            ->assertSee('Caftan brodé');

        $this->withSession(['locale' => 'en'])
            ->get(route('tracking.show'))
            ->assertOk()
            ->assertSee('Track my order');
    }
}
