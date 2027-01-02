<?php
namespace Database\Factories;
use App\Models\Order;
use App\Models\TailorClient;
use App\Models\User;
use App\Models\ClientProfile;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ClientProfile> */
class ClientProfileFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->client(), 'address' => fake()->address(), 'gender' => fake()->randomElement(['female','male','other','prefer_not_say']),
        ];
    }
}
