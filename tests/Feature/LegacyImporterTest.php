<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Legacy\LegacyImportException;
use App\Services\Legacy\LegacyImporter;
use App\Services\Legacy\LegacyVerifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LegacyImporterTest extends TestCase
{
    use RefreshDatabase;

    private const SYNTHETIC_PASSWORD = 'synthetic-stage8-password';

    private ?string $syntheticHash = null;

    public function test_repo_dry_run_reports_counts_and_issues_without_dropping(): void
    {
        $report = app(LegacyImporter::class)->analyze('repo', [
            'tailors' => [
                ['id' => 1, 'email' => 'a@khayati.ma', 'username' => 'atelier-a'],
                ['id' => 2, 'email' => 'A@khayati.ma', 'username' => 'atelier-b'],
            ],
            'clients' => [['id' => 1, 'tailor_id' => 1], ['id' => 2, 'tailor_id' => 99]],
            'commandes' => [
                ['id' => 1, 'tailor_id' => 1, 'client_id' => 1, 'status' => 'In Progress',
                 'order_code' => 'KHY-1001', 'tracking_code' => 'TRK-1001', 'price' => 100, 'advance_payment' => 150],
                ['id' => 2, 'tailor_id' => 1, 'client_id' => 1, 'status' => 'Bizarre',
                 'order_code' => 'KHY-1001', 'tracking_code' => 'TRK-1002', 'price' => 100, 'advance_payment' => 0],
            ],
            'portfolio_images' => [['id' => 1, 'tailor_id' => 77]],
        ]);

        $this->assertSame(7, $report['total_rows']);
        $this->assertSame(2, $report['tables']['orders']['rows']);
        $issues = implode("\n", $report['issues']);
        $this->assertStringContainsString('duplicate email', $issues);
        $this->assertStringContainsString('orphan tailor_id 99', $issues);
        $this->assertStringContainsString('advance_payment exceeds price', $issues);
        $this->assertStringContainsString('unknown status', $issues);
        $this->assertStringContainsString('duplicate order_code', $issues);
        $this->assertStringContainsString('portfolio_images#1: orphan', $issues);
        $this->assertDatabaseCount('users', 0);
    }

    public function test_zip_dry_run_reports_role_status_and_stars_issues(): void
    {
        $report = app(LegacyImporter::class)->analyze('zip', [
            'users' => [
                ['id' => 1, 'email' => 'c@khayati.ma', 'role' => 'client'],
                ['id' => 2, 'email' => 't@khayati.ma', 'role' => 'admin'],
            ],
            'requests' => [['id' => 1, 'client_id' => 1, 'tailor_id' => 42, 'status' => 'seen']],
            'ratings_reviews' => [['id' => 1, 'client_id' => 1, 'tailor_id' => 2, 'stars' => 9]],
        ]);

        $issues = implode("\n", $report['issues']);
        $this->assertStringContainsString('unknown role', $issues);
        $this->assertStringContainsString('orphan tailor_id 42', $issues);
        $this->assertStringContainsString('unknown status', $issues);
        $this->assertStringContainsString('invalid stars', $issues);
    }

    public function test_command_requires_dry_run_or_force(): void
    {
        $file = $this->writeDatasetFile($this->fixture('zip'));

        $this->artisan('khayati:legacy-import', ['source' => 'zip', '--file' => $file])
            ->expectsOutputToContain('requires --force')
            ->assertFailed();
        $this->assertDatabaseCount('users', 0);

        $this->artisan('khayati:legacy-import', ['source' => 'zip', '--file' => $file, '--dry-run' => true])
            ->expectsOutputToContain('No issues found')
            ->assertSuccessful();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_repo_import_preserves_ids_hashes_french_statuses_images_and_sequence(): void
    {
        $dataset = $this->fixture('repo');
        $hash = $dataset['tailors'][0]['password'];

        $report = app(LegacyImporter::class)->import('repo', $dataset, ['force' => true]);

        $this->assertSame([], $report['issues']);
        $this->assertSame(10, $report['id_map']['users']['10']);
        $this->assertSame(1044, $report['code_sequence_next']);
        $this->assertDatabaseHas('users', [
            'id' => 10,
            'username' => 'synthetic-atelier',
            'password' => $hash,
            'avatar_path' => 'avatars/synthetic-tailor.jpg',
        ]);
        $this->assertTrue(Auth::attempt([
            'email' => 'tailor10@synthetic.khayati.test',
            'password' => self::SYNTHETIC_PASSWORD,
        ]));
        Auth::logout();

        $profiles = DB::table('tailor_profiles')->orderBy('user_id')->get();
        $this->assertSame('atelier-synthetic-casablanca', $profiles[0]->slug);
        $this->assertSame('atelier-synthetic-rabat', $profiles[1]->slug);
        $this->assertDatabaseHas('tailor_clients', [
            'id' => 20, 'tailor_id' => 10, 'gender' => 'female', 'shoulders' => '42cm', 'linked_user_id' => null,
        ]);
        $this->assertDatabaseHas('orders', [
            'id' => 30, 'status' => 'delivered', 'order_code' => 'KHY-1042', 'tracking_code' => 'TRK-1042',
        ]);
        $this->assertSame('1200.00', number_format((float) DB::table('orders')->where('id', 30)->value('balance'), 2, '.', ''));
        $this->assertDatabaseHas('orders', ['id' => 31, 'status' => 'pending']);
        $this->assertDatabaseHas('order_status_history', ['order_id' => 30, 'to_status' => 'delivered']);
        $this->assertDatabaseHas('portfolio_items', ['id' => 40, 'image_path' => 'portfolio/synthetic-caftan.jpg']);
        $this->assertDatabaseHas('legacy_import_map', ['source' => 'repo', 'entity' => 'orders', 'legacy_id' => '30', 'new_id' => 30]);

        $verification = app(LegacyVerifier::class)->verify('repo', $dataset, checkFiles: false);
        $this->assertTrue($verification['ok'], implode("\n", $verification['issues']));
        $this->assertEquals(['delivered' => 1, 'pending' => 1], $verification['statuses']['orders']);
        $this->assertSame(1044, $verification['code_sequence']['next_value']);

        $second = app(LegacyImporter::class)->import('repo', $dataset, ['force' => true]);
        $this->assertSame([], $second['imported']);
        $this->assertSame(2, $second['skipped']['users']);
        $this->assertDatabaseCount('users', 2);
        $this->assertDatabaseCount('orders', 2);
        $this->assertDatabaseCount('legacy_import_map', 11);
    }

    public function test_zip_import_preserves_duplicate_reviews_ai_path_measurements_and_rating_cache(): void
    {
        $dataset = $this->fixture('zip');
        $report = app(LegacyImporter::class)->import('zip', $dataset, ['force' => true]);

        $this->assertSame(10, $report['id_map']['users']['10']);
        $this->assertTrue(Auth::attempt([
            'email' => 'client10@synthetic.khayati.test',
            'password' => self::SYNTHETIC_PASSWORD,
        ]));
        Auth::logout();

        $this->assertDatabaseHas('users', [
            'id' => 11,
            'role' => 'tailor',
            'avatar_path' => 'https://example.test/synthetic-profile.jpg',
        ]);
        $this->assertDatabaseHas('measurements', ['id' => 22, 'client_id' => 10, 'shoulders' => null, 'sleeve' => null]);
        $this->assertDatabaseHas('tailoring_requests', [
            'id' => 30,
            'status' => 'accepted',
            'ai_image_path' => 'https://example.test/synthetic-ai-reference.jpg',
        ]);
        $this->assertDatabaseCount('reviews', 3);
        $this->assertSame(2, DB::table('reviews')->where('client_id', 10)->where('tailor_id', 11)->count());
        $profile = DB::table('tailor_profiles')->where('user_id', 11)->first();
        $this->assertSame(3, (int) $profile->reviews_count);
        $this->assertSame('4.00', number_format((float) $profile->average_rating, 2, '.', ''));
        $this->assertStringContainsString('will all be preserved', implode("\n", $report['warnings']));

        $verification = app(LegacyVerifier::class)->verify('zip', $dataset);
        $this->assertTrue($verification['ok'], implode("\n", $verification['issues']));
        $this->assertSame(['accepted' => 1], $verification['statuses']['tailoring_requests']);
        $this->assertSame(4.0, $verification['rating_averages_by_tailor_user_id']['11']['average']);
    }

    public function test_repo_then_zip_union_import_allocates_new_ids_on_collision_without_merging(): void
    {
        $importer = app(LegacyImporter::class);
        $importer->import('repo', $this->fixture('repo'), ['force' => true]);
        $zipReport = $importer->import('zip', $this->fixture('zip'), ['force' => true]);

        $this->assertNotSame(10, $zipReport['id_map']['users']['10']);
        $this->assertDatabaseCount('users', 5);
        $this->assertDatabaseHas('users', ['email' => 'tailor10@synthetic.khayati.test']);
        $this->assertDatabaseHas('users', ['email' => 'client10@synthetic.khayati.test']);
        $this->assertDatabaseCount('orders', 2);
        $this->assertDatabaseCount('reviews', 3);

        $verification = app(LegacyVerifier::class)->verify('zip', $this->fixture('zip'), checkFiles: false);
        $this->assertTrue($verification['ok'], implode("\n", $verification['issues']));
    }

    public function test_invalid_dataset_rolls_back_and_unmapped_or_conflicting_targets_are_refused(): void
    {
        $dataset = $this->fixture('zip');
        $dataset['requests'][0]['tailor_id'] = 999;

        try {
            app(LegacyImporter::class)->import('zip', $dataset, ['force' => true]);
            $this->fail('Expected orphan import to be refused.');
        } catch (LegacyImportException $e) {
            $this->assertStringContainsString('orphan tailor_id 999', implode("\n", $e->report['issues']));
        }
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('legacy_import_map', 0);

        User::factory()->create(['email' => 'existing@synthetic.khayati.test']);
        try {
            app(LegacyImporter::class)->import('zip', $this->fixture('zip'), ['force' => true]);
            $this->fail('Expected unmapped target to be refused.');
        } catch (LegacyImportException $e) {
            $this->assertStringContainsString('unmapped row', implode("\n", $e->report['issues']));
        }
        $this->assertDatabaseCount('users', 1);
    }

    public function test_changed_source_row_and_production_import_are_refused(): void
    {
        $dataset = $this->fixture('zip');
        app(LegacyImporter::class)->import('zip', $dataset, ['force' => true]);
        $dataset['users'][0]['name'] = 'Changed Synthetic Name';

        try {
            app(LegacyImporter::class)->import('zip', $dataset, ['force' => true]);
            $this->fail('Expected checksum conflict.');
        } catch (LegacyImportException $e) {
            $this->assertStringContainsString('already imported from different source data', implode("\n", $e->report['issues']));
        }
        $this->assertDatabaseHas('users', ['email' => 'client10@synthetic.khayati.test', 'name' => 'Synthetic Marketplace Client']);

        $originalEnvironment = app()->environment();
        app()->detectEnvironment(fn () => 'production');
        try {
            app(LegacyImporter::class)->import('repo', $this->fixture('repo'), ['force' => true]);
            $this->fail('Expected production import to be refused.');
        } catch (LegacyImportException $e) {
            $this->assertStringContainsString('refused in production', $e->getMessage());
        } finally {
            app()->detectEnvironment(fn () => $originalEnvironment);
        }
    }

    public function test_local_images_can_be_copied_and_missing_assets_refuse_import(): void
    {
        Storage::fake('public');
        $assetsRoot = sys_get_temp_dir().'/khayati-stage8-assets-'.uniqid();
        mkdir($assetsRoot.'/back_end/uploads/avatars', 0777, true);
        mkdir($assetsRoot.'/back_end/uploads/portfolio', 0777, true);
        file_put_contents($assetsRoot.'/back_end/uploads/avatars/synthetic-tailor.jpg', 'synthetic-avatar');
        file_put_contents($assetsRoot.'/back_end/uploads/portfolio/synthetic-caftan.jpg', 'synthetic-portfolio');

        try {
            $report = app(LegacyImporter::class)->import('repo', $this->fixture('repo'), [
                'force' => true,
                'assets_root' => $assetsRoot,
                'copy_images' => true,
            ]);
            $this->assertCount(2, $report['copied_images']);
            Storage::disk('public')->assertExists('avatars/synthetic-tailor.jpg');
            Storage::disk('public')->assertExists('portfolio/synthetic-caftan.jpg');

            $verification = app(LegacyVerifier::class)->verify('repo', $this->fixture('repo'));
            $this->assertTrue($verification['ok'], implode("\n", $verification['issues']));
        } finally {
            $this->removeDirectory($assetsRoot);
        }
    }

    public function test_missing_asset_is_reported_before_any_database_write(): void
    {
        $assetsRoot = sys_get_temp_dir().'/khayati-stage8-empty-assets-'.uniqid();
        mkdir($assetsRoot, 0777, true);

        try {
            app(LegacyImporter::class)->import('repo', $this->fixture('repo'), [
                'force' => true,
                'assets_root' => $assetsRoot,
                'copy_images' => true,
            ]);
            $this->fail('Expected missing assets to refuse import.');
        } catch (LegacyImportException $e) {
            $this->assertStringContainsString('Missing legacy image file', implode("\n", $e->report['issues']));
        } finally {
            $this->removeDirectory($assetsRoot);
        }
        $this->assertDatabaseCount('users', 0);
    }

    public function test_verifier_reports_rating_sequence_and_missing_image_problems(): void
    {
        $dataset = $this->fixture('zip');
        app(LegacyImporter::class)->import('zip', $dataset, ['force' => true]);
        DB::table('tailor_profiles')->where('user_id', 11)->update(['average_rating' => 1.00, 'reviews_count' => 1]);
        DB::table('portfolio_items')->where('id', 50)->update(['image_path' => 'portfolio/missing-synthetic.jpg']);

        $report = app(LegacyVerifier::class)->verify('zip', $dataset);
        $this->assertFalse($report['ok']);
        $issues = implode("\n", $report['issues']);
        $this->assertStringContainsString('Rating cache mismatch', $issues);
        $this->assertStringContainsString('Missing local image file', $issues);
        $this->assertStringContainsString('Image path mismatch', $issues);
    }

    public function test_import_and_verify_commands_report_success(): void
    {
        $dataset = $this->fixture('zip');
        $file = $this->writeDatasetFile($dataset);

        $this->artisan('khayati:legacy-import', [
            'source' => 'zip', '--file' => $file, '--force' => true,
        ])->expectsOutputToContain('Verification: OK')->assertSuccessful();

        $this->artisan('khayati:legacy-verify', [
            'source' => 'zip', '--file' => $file,
        ])->expectsOutputToContain('verification: OK')->assertSuccessful();
    }

    /** @return array<string, mixed> */
    private function fixture(string $source): array
    {
        $path = base_path("tests/Fixtures/legacy/{$source}.synthetic.json");
        $json = str_replace(
            '__SYNTHETIC_BCRYPT_HASH__',
            $this->syntheticHash ??= Hash::make(self::SYNTHETIC_PASSWORD),
            (string) file_get_contents($path)
        );

        return json_decode($json, true, flags: JSON_THROW_ON_ERROR);
    }

    private function writeDatasetFile(array $dataset): string
    {
        $file = tempnam(sys_get_temp_dir(), 'khayati-legacy-').'.json';
        file_put_contents($file, json_encode($dataset, JSON_THROW_ON_ERROR));
        $this->beforeApplicationDestroyed(fn () => @unlink($file));

        return $file;
    }

    private function removeDirectory(string $directory): void
    {
        if (! is_dir($directory)) {
            return;
        }
        $items = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($items as $item) {
            $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
        }
        rmdir($directory);
    }
}
