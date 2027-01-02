<?php
namespace Database\Factories;
use App\Models\Order;
use App\Models\TailorClient;
use App\Models\User;
use App\Models\LegacyImportMap;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<LegacyImportMap> */
class LegacyImportMapFactory extends Factory
{
    public function definition(): array
    {
        return [
            'source' => 'zip', 'entity' => 'users', 'legacy_id' => (string) fake()->unique()->numberBetween(1, 999999), 'new_id' => null, 'row_checksum' => hash('sha256', fake()->uuid()), 'imported_at' => null,
        ];
    }
}
