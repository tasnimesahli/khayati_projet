<?php
namespace Database\Factories;
use App\Models\Order;
use App\Models\TailorClient;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<TailorClient> */
class TailorClientFactory extends Factory
{
    public function definition(): array
    {
        return [
            'tailor_id' => User::factory()->tailor(), 'linked_user_id' => null,
            'name' => fake()->name(), 'phone' => fake()->phoneNumber(), 'email' => fake()->safeEmail(),
            'city' => 'Casablanca', 'address' => fake()->address(), 'gender' => fake()->randomElement(['female','male']),
            'shoulders' => '44', 'chest' => '96', 'waist' => '80', 'hips' => '100',
            'sleeves' => '62', 'neck' => '38', 'total_length' => '140', 'notes' => null,
        ];
    }
}
