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
            'client_id' => User::factory()->client(), 'tailor_id' => User::factory()->tailor(),
            'first_name' => fake()->firstName(), 'last_name' => fake()->lastName(),
            'city' => 'Casablanca', 'phone' => fake()->phoneNumber(),
            'desired_date' => now()->addDays(21)->toDateString(), 'garment_type' => 'Caftan',
            'description' => fake()->sentence(), 'inspiration_photo_path' => null,
            'measurements' => ['shoulders'=>44,'chest'=>96,'waist'=>80,'hips'=>100,'sleeve'=>62,'neck'=>38,'length'=>140,'notes'=>null],
            'status' => 'pending', 'ai_image_path' => null, 'modified_at' => null, 'cancelled_at' => null, 'responded_at' => null,
        ];
    }
}
