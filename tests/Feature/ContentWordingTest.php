<?php
namespace Tests\Feature;

use Database\Seeders\KhayatiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ContentWordingTest extends TestCase
{
    use RefreshDatabase;

    /** Seeded content and visible language strings carry no demo/test wording. */
    public function test_seeded_content_and_language_strings_have_no_demo_wording(): void
    {
        $this->seed(KhayatiSeeder::class);

        $pattern = '/demo|démo|démonstration|تجريبي|\.test\b/iu';
        $offenders = [];

        $tables = DB::connection()->getDriverName() === 'sqlite'
            ? collect(DB::select("SELECT name FROM sqlite_master WHERE type = 'table'"))->pluck('name')
            : collect(DB::select('SHOW TABLES'))->map(fn ($row) => array_values((array) $row)[0]);

        foreach ($tables as $table) {
            if (in_array($table, ['migrations', 'sqlite_sequence'], true)) {
                continue;
            }
            foreach (DB::table($table)->get() as $row) {
                foreach ((array) $row as $column => $value) {
                    if (is_string($value) && preg_match($pattern, $value)) {
                        $offenders[] = "{$table}.{$column}: {$value}";
                    }
                }
            }
        }

        foreach (glob(lang_path('*/*.php')) as $file) {
            $walk = function (array $items) use (&$walk, &$offenders, $file, $pattern): void {
                foreach ($items as $value) {
                    if (is_array($value)) {
                        $walk($value);
                    } elseif (is_string($value) && preg_match($pattern, $value)) {
                        $offenders[] = basename(dirname($file)).'/'.basename($file).": {$value}";
                    }
                }
            };
            $walk(require $file);
        }

        $this->assertSame([], $offenders);
        $this->assertDatabaseHas('users', ['email' => 'salma@khayati.ma']);
        $this->assertDatabaseHas('users', ['name' => 'Nadia El Fassi', 'email' => 'nadia@khayati.ma']);
        $this->assertDatabaseHas('orders', ['tracking_code' => 'TRK-1001-KHAY01']);
    }
}
