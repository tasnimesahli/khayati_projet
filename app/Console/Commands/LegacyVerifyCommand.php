<?php

namespace App\Console\Commands;

use App\Services\Legacy\LegacyVerifier;
use Illuminate\Console\Command;

class LegacyVerifyCommand extends Command
{
    protected $signature = 'khayati:legacy-verify
        {source? : Optional legacy schema source: repo or zip}
        {--file= : Optional JSON export to compare against the import map}
        {--skip-file-check : Do not require local image files to exist}
        {--json : Print the full verification report as JSON}';

    protected $description = 'Verify migrated Khayati counts, statuses, FK orphans, ratings, images, and code sequence';

    public function handle(LegacyVerifier $verifier): int
    {
        $source = $this->argument('source');
        $file = $this->option('file');
        $dataset = null;

        if (($source === null) !== ($file === null)) {
            $this->error('Provide both a source and --file=<JSON export>, or neither for database-only verification.');
            return self::FAILURE;
        }
        if ($file !== null) {
            if (! is_file($file)) {
                $this->error('Provide --file=<path to JSON export>.');
                return self::FAILURE;
            }
            $dataset = json_decode((string) file_get_contents($file), true);
            if (! is_array($dataset)) {
                $this->error('File does not contain a JSON object of tables.');
                return self::FAILURE;
            }
        }

        try {
            $report = $verifier->verify($source, $dataset, checkFiles: ! $this->option('skip-file-check'));
        } catch (\InvalidArgumentException $e) {
            $this->error($e->getMessage());
            return self::FAILURE;
        }

        if ($this->option('json')) {
            $this->line(json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        } else {
            $this->info('Khayati migration verification: '.($report['ok'] ? 'OK' : 'FAILED'));
            $this->table(
                ['Table', 'Rows', 'Min ID', 'Max ID'],
                collect($report['tables'])->map(fn ($t, $table) => [$table, $t['rows'], $t['min_id'] ?? '-', $t['max_id'] ?? '-'])->all()
            );
            $this->line('Order statuses: '.json_encode($report['statuses']['orders']));
            $this->line('Request statuses: '.json_encode($report['statuses']['tailoring_requests']));
            $this->line('Rating averages by tailor user ID: '.json_encode($report['rating_averages_by_tailor_user_id']));
            $this->line('Images: '.$report['images']['external'].' external, '.$report['images']['local'].' local, '.count($report['images']['missing_local']).' missing.');
            $this->line('Code sequence: largest='.$report['code_sequence']['largest_code_number'].', next='.($report['code_sequence']['next_value'] ?? 'missing'));
            foreach ($report['warnings'] as $warning) {
                $this->warn('Warning: '.$warning);
            }
            foreach ($report['issues'] as $issue) {
                $this->error($issue);
            }
        }

        return $report['ok'] ? self::SUCCESS : self::FAILURE;
    }
}
