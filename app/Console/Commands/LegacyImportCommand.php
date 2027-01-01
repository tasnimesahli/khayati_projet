<?php
namespace App\Console\Commands;

use App\Services\Legacy\LegacyImporter;
use Illuminate\Console\Command;

class LegacyImportCommand extends Command
{
    protected $signature = 'khayati:legacy-import
        {source : Legacy schema source: repo or zip}
        {--file= : Path to a JSON export {table: [rows]}}
        {--dry-run : Analyze and report only (the only mode available before Stage 8)}';

    protected $description = 'Analyze a legacy Khayati dataset and report mapping counts and issues (dry-run)';

    public function handle(LegacyImporter $importer): int
    {
        if (! $this->option('dry-run')) {
            $this->error('Real importing is disabled until Stage 8 with a confirmed data source. Re-run with --dry-run.');

            return self::FAILURE;
        }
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
            $report = $importer->analyze($this->argument('source'), $dataset);
        } catch (\InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info("Legacy dry-run report (source: {$report['source']}, total rows: {$report['total_rows']})");
        $this->table(
            ['Legacy table', 'Rows', 'Maps to'],
            collect($report['tables'])->map(fn ($t) => [$t['legacy_table'], $t['rows'], $t['mapped_to']])->all()
        );
        if ($report['issues'] === []) {
            $this->info('No issues found. Nothing was written (dry-run).');
        } else {
            $this->warn(count($report['issues']).' issue(s) requiring manual resolution (nothing dropped, nothing written):');
            foreach ($report['issues'] as $issue) {
                $this->line(' - '.$issue);
            }
        }

        return self::SUCCESS;
    }
}
