<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Initial Khayati content. KhayatiSeeder itself refuses to run
        // in production.
        $this->call(KhayatiSeeder::class);
    }
}
