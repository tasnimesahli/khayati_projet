<?php
namespace Database\Factories;
use App\Models\Order;
use App\Models\TailorClient;
use App\Models\User;
use App\Models\CodeSequence;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<CodeSequence> */
class CodeSequenceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'sequence_key' => fake()->unique()->word(), 'next_value' => 1,
        ];
    }
}
