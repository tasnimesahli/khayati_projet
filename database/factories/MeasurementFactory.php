<?php
namespace Database\Factories;
use App\Models\Order;
use App\Models\TailorClient;
use App\Models\User;
use App\Models\Measurement;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Measurement> */
class MeasurementFactory extends Factory
{
    public function definition(): array
    {
        return [
            'client_id' => User::factory()->client(), 'chest' => 96, 'waist' => 80, 'hips' => 100, 'shoulders' => 44, 'sleeve' => 62, 'neck' => 38, 'length' => 140, 'notes' => null,
        ];
    }
}
