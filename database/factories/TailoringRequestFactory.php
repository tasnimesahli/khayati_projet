<?php
namespace Database\Factories;
use App\Models\Order;
use App\Models\TailorClient;
use App\Models\User;
use App\Models\TailoringRequest;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<TailoringRequest> */
class TailoringRequestFactory extends Factory
{
    public function definition(): array
    {
        return [
            'client_id' => User::factory()->client(), 'tailor_id' => User::factory()->tailor(), 'description' => fake()->sentence(), 'status' => 'pending', 'ai_image_path' => null, 'responded_at' => null,
        ];
    }
}
