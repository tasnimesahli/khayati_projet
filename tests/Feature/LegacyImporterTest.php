<?php
namespace Tests\Feature;

use App\Services\Legacy\LegacyImporter;
use Tests\TestCase;

class LegacyImporterTest extends TestCase
{
    public function test_repo_dry_run_reports_counts_and_issues_without_dropping(): void
    {
        $report = app(LegacyImporter::class)->analyze('repo', [
            'tailors' => [
                ['id' => 1, 'email' => 'a@demo.test', 'username' => 'atelier-a'],
                ['id' => 2, 'email' => 'A@demo.test', 'username' => 'atelier-b'],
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
    }

    public function test_zip_dry_run_reports_role_status_and_stars_issues(): void
    {
        $report = app(LegacyImporter::class)->analyze('zip', [
            'users' => [
                ['id' => 1, 'email' => 'c@demo.test', 'role' => 'client'],
                ['id' => 2, 'email' => 't@demo.test', 'role' => 'admin'],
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

    public function test_command_requires_dry_run(): void
    {
        $this->artisan('khayati:legacy-import', ['source' => 'repo'])
            ->expectsOutputToContain('disabled until Stage 8')
            ->assertFailed();
    }
}
