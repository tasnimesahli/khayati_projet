<?php

namespace App\Console\Commands;

use App\Services\Legacy\LegacyImportException;
use App\Services\Legacy\LegacyImporter;
use App\Services\Legacy\LegacyVerifier;
use Illuminate\Console\Command;

class LegacyImportCommand extends Command
{
    protected $signature = 'khayati:legacy-import
        {source : Legacy schema source: repo or zip}
        {--file= : Path to a JSON export {table: [rows]}}
        {--dry-run : Analyze and report only; write nothing}
        {--force : Acknowledge an empty/staging target and perform the transactional import}
        {--assets-root= : Directory containing legacy local image files}
        {--copy-images : Copy local legacy images to their mapped destinations}
        {--no-preserve-ids : Allocate new IDs instead of preserving free legacy IDs}
        {--json : Print the report as JSON}';

    protected $description = 'Analyze or transactionally import a legacy Khayati JSON export with verification reporting';

    public function handle(LegacyImporter $importer, LegacyVerifier $verifier): int
    {
        $file = $this->option('file');
        if (! $file || ! is_file($file)) {
            $this->error('Provide --file=<path to JSON export>.');
            return self::FAILURE;
        }
        $dataset = json_decode((string) file_get_contents($file), true);
        if (! is_array($dataset)) {
            $this->error('File does not contain a JSON object of tables.');
            return self::FAILURE;
        }

        try {
            if ($this->option('dry-run')) {
                $report = $importer->analyze($this->argument('source'), $dataset);
                $this->printReport($report, true);
                return $report['issues'] === [] ? self::SUCCESS : self::FAILURE;
            }

            if (! $this->option('force')) {
                $this->error('Actual importing requires --force to acknowledge an empty/staging target database. Use --dry-run to analyze only.');
                return self::FAILURE;
            }

            $report = $importer->import($this->argument('source'), $dataset, [
                'force' => true,
                'preserve_ids' => ! $this->option('no-preserve-ids'),
                'assets_root' => $this->option('assets-root'),
                'copy_images' => (bool) $this->option('copy-images'),
            ]);

            $verification = $verifier->verify(
                $this->argument('source'),
                $dataset,
                checkFiles: (bool) $this->option('copy-images')
            );
            $report['verification'] = $verification;
            $this->printReport($report, false);

            return $verification['ok'] ? self::SUCCESS : self::FAILURE;
        } catch (\InvalidArgumentException|LegacyImportException $e) {
            if ($e instanceof LegacyImportException && $e->report !== []) {
                $this->printReport($e->report, (bool) $this->option('dry-run'));
            }
            $this->error($e->getMessage());
            return self::FAILURE;
        }
    }

    private function printReport(array $report, bool $dryRun): void
    {
        if ($this->option('json')) {
            $this->line(json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
            return;
        }

        $mode = $dryRun ? 'dry-run' : 'import';
        $this->info("Legacy {$mode} report (source: {$report['source']}, total rows: {$report['total_rows']})");
        $this->table(
            ['Legacy table', 'Rows', 'Maps to'],
            collect($report['tables'])->map(fn ($t) => [$t['legacy_table'], $t['rows'], $t['mapped_to']])->all()
        );

        if (! $dryRun && isset($report['imported'])) {
            $this->info('Imported: '.json_encode($report['imported']));
            $this->info('Skipped as already imported: '.json_encode($report['skipped']));
            $this->info('Next order-code sequence value: '.$report['code_sequence_next']);
        }
        foreach ($report['warnings'] ?? [] as $warning) {
            $this->warn('Warning: '.$warning);
        }
        foreach ($report['image_mappings'] ?? [] as $mapping) {
            $this->line("Image {$mapping['table']}#{$mapping['legacy_id']} {$mapping['field']}: {$mapping['from']} -> {$mapping['to']}");
        }
        if (($report['issues'] ?? []) === []) {
            $this->info($dryRun ? 'No issues found. Nothing was written (dry-run).' : 'No import issues found.');
        } else {
            $this->warn(count($report['issues']).' issue(s) requiring manual resolution (nothing dropped):');
            foreach ($report['issues'] as $issue) {
                $this->line(' - '.$issue);
            }
        }
        if (isset($report['verification'])) {
            $verification = $report['verification'];
            $this->info('Verification: '.($verification['ok'] ? 'OK' : 'FAILED'));
            foreach ($verification['issues'] as $issue) {
                $this->line(' - '.$issue);
            }
        }
    }
}
