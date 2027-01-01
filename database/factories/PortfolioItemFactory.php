<?php
namespace Database\Factories;
use App\Models\Order;
use App\Models\TailorClient;
use App\Models\User;
use App\Models\PortfolioItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<PortfolioItem> */
class PortfolioItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'tailor_id' => User::factory()->tailor(), 'image_path' => 'https://placehold.co/800x1000', 'title' => fake()->words(3, true), 'caption' => fake()->sentence(), 'description' => null, 'sort_order' => 0,
        ];
    }
}
