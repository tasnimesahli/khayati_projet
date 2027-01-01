<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Demo data only for now (no real customer import). DemoSeeder
        // itself refuses to run in production.
        $this->call(DemoSeeder::class);
    }
}
