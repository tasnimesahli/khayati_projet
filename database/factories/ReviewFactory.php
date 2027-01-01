<?php
namespace Database\Factories;
use App\Models\Order;
use App\Models\TailorClient;
use App\Models\User;
use App\Models\Review;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Review> */
class ReviewFactory extends Factory
{
    public function definition(): array
    {
        return [
            'client_id' => User::factory()->client(), 'tailor_id' => User::factory()->tailor(), 'stars' => fake()->numberBetween(3, 5), 'comment' => fake()->sentence(), 'order_id' => null, 'is_verified' => false,
        ];
    }
}
