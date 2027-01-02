<?php
namespace Database\Factories;
use App\Models\Order;
use App\Models\TailorClient;
use App\Models\User;
use App\Models\TailorProfile;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<TailorProfile> */
class TailorProfileFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->tailor(),
            'slug' => fake()->unique()->slug(3),
            'shop_name' => fake()->company(),
            'city' => fake()->randomElement(['Casablanca', 'Rabat', 'Marrakech', 'Agadir', 'Tanger', 'Fès', 'Oujda']),
            'specialty' => fake()->randomElement(['Caftan', 'Djellaba', 'Takchita', 'Costume', 'Robe']),
            'bio' => fake()->sentence(),
            'average_rating' => null,
            'reviews_count' => 0,
        ];
    }
}
