<?php
namespace Database\Factories;
use App\Models\Order;
use App\Models\TailorClient;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Order> */
class OrderFactory extends Factory
{
    public function definition(): array
    {
        return [
            'tailor_id' => User::factory()->tailor(),
            'tailor_client_id' => TailorClient::factory(),
            'order_code' => 'KHY-'.fake()->unique()->numberBetween(1000, 999999),
            'tracking_code' => 'TRK-'.fake()->unique()->numberBetween(1000, 999999).'-'.strtoupper(fake()->lexify('??????')),
            'clothing_type' => fake()->randomElement(['Caftan', 'Djellaba', 'Takchita']),
            'description' => fake()->sentence(), 'measurements_snapshot' => "Chest: 96\nWaist: 80",
            'status' => 'pending', 'client_comment' => null,
            'price' => 1200, 'advance_payment' => 400, 'currency' => 'MAD',
            'delivery_date' => now()->addDays(14)->toDateString(), 'delivered_at' => null,
        ];
    }
}
