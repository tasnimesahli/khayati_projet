<?php
namespace App\Services\Legacy;

/**
 * Legacy importer skeleton (Stage 1): dry-run analysis and verification
 * reporting for the two legacy schemas. Real importing is Stage 8 and
 * requires a confirmed data source; nothing is written here and no row
 * is ever silently dropped — problems are reported as issues.
 *
 * Input format (JSON export): { "table_name": [ {column: value, ...}, ... ] }
 */
class LegacyImporter
{
    /** Legacy table => new table, per source. */
    public const MAPPINGS = [
        'repo' => [
            'tailors' => 'users+tailor_profiles',
            'clients' => 'tailor_clients',
            'commandes' => 'orders',
            'portfolio_images' => 'portfolio_items',
        ],
        'zip' => [
            'users' => 'users',
            'tailor_profiles' => 'tailor_profiles',
            'client_profiles' => 'client_profiles',
            'measurements' => 'measurements',
            'requests' => 'tailoring_requests',
            'ratings_reviews' => 'reviews',
            'gallery_portfolio' => 'portfolio_items',
        ],
    ];

    private const ORDER_STATUSES = ['Pending', 'In Progress', 'Completed', 'Delivered', 'pending', 'in_progress', 'completed', 'delivered'];
    private const REQUEST_STATUSES = ['pending', 'accepted', 'declined'];

    /**
     * @param  array<string, array<int, array<string, mixed>>>  $dataset
     * @return array{source: string, tables: array<string, array{legacy_table: string, rows: int, mapped_to: string}>, issues: array<int, string>, total_rows: int}
     */
    public function analyze(string $source, array $dataset): array
    {
        if (! isset(self::MAPPINGS[$source])) {
            throw new \InvalidArgumentException("Unknown legacy source [{$source}]. Use repo or zip.");
        }

        $issues = [];
        $tables = [];
        $total = 0;

        foreach (self::MAPPINGS[$source] as $legacyTable => $mappedTo) {
            $rows = $dataset[$legacyTable] ?? [];
            $tables[$mappedTo] = ['legacy_table' => $legacyTable, 'rows' => count($rows), 'mapped_to' => $mappedTo];
            $total += count($rows);
        }
        foreach (array_keys($dataset) as $table) {
            if (! isset(self::MAPPINGS[$source][$table])) {
                $issues[] = "Unknown legacy table [{$table}] for source [{$source}]: not mapped, needs manual review.";
            }
        }

        $source === 'repo' ? $this->checkRepo($dataset, $issues) : $this->checkZip($dataset, $issues);

        return ['source' => $source, 'tables' => $tables, 'issues' => $issues, 'total_rows' => $total];
    }

    /** @param array<int, string> $issues */
    private function checkRepo(array $dataset, array &$issues): void
    {
        $tailorIds = $this->ids($dataset['tailors'] ?? []);
        $clientIds = $this->ids($dataset['clients'] ?? []);
        $this->checkDuplicates($dataset['tailors'] ?? [], 'email', 'tailors', $issues);
        $this->checkDuplicates($dataset['tailors'] ?? [], 'username', 'tailors', $issues);

        foreach ($dataset['clients'] ?? [] as $row) {
            if (! in_array($row['tailor_id'] ?? null, $tailorIds, true)) {
                $issues[] = "clients#{$row['id']}: orphan tailor_id ".($row['tailor_id'] ?? 'null').'.';
            }
        }
        foreach ($dataset['commandes'] ?? [] as $row) {
            if (! in_array($row['tailor_id'] ?? null, $tailorIds, true)) {
                $issues[] = "commandes#{$row['id']}: orphan tailor_id ".($row['tailor_id'] ?? 'null').'.';
            }
            if (! in_array($row['client_id'] ?? null, $clientIds, true)) {
                $issues[] = "commandes#{$row['id']}: orphan client_id ".($row['client_id'] ?? 'null').'.';
            }
            if (! in_array($row['status'] ?? null, self::ORDER_STATUSES, true)) {
                $issues[] = "commandes#{$row['id']}: unknown status [".($row['status'] ?? 'null').'].';
            }
            if (($row['advance_payment'] ?? 0) > ($row['price'] ?? 0)) {
                $issues[] = "commandes#{$row['id']}: advance_payment exceeds price.";
            }
        }
        $this->checkDuplicates($dataset['commandes'] ?? [], 'order_code', 'commandes', $issues);
        $this->checkDuplicates($dataset['commandes'] ?? [], 'tracking_code', 'commandes', $issues);
        foreach ($dataset['portfolio_images'] ?? [] as $row) {
            if (! in_array($row['tailor_id'] ?? null, $tailorIds, true)) {
                $issues[] = "portfolio_images#{$row['id']}: orphan tailor_id ".($row['tailor_id'] ?? 'null').' (preserve file, resolve manually).';
            }
        }
    }

    /** @param array<int, string> $issues */
    private function checkZip(array $dataset, array &$issues): void
    {
        $userIds = $this->ids($dataset['users'] ?? []);
        $this->checkDuplicates($dataset['users'] ?? [], 'email', 'users', $issues);

        foreach ($dataset['users'] ?? [] as $row) {
            if (! in_array($row['role'] ?? null, ['client', 'tailor'], true)) {
                $issues[] = "users#{$row['id']}: unknown role [".($row['role'] ?? 'null').'].';
            }
        }
        foreach (['tailor_profiles', 'client_profiles'] as $table) {
            foreach ($dataset[$table] ?? [] as $row) {
                if (! in_array($row['user_id'] ?? null, $userIds, true)) {
                    $issues[] = "{$table}#{$row['id']}: orphan user_id ".($row['user_id'] ?? 'null').'.';
                }
            }
        }
        foreach ($dataset['measurements'] ?? [] as $row) {
            if (! in_array($row['client_id'] ?? null, $userIds, true)) {
                $issues[] = "measurements#{$row['id']}: orphan client_id ".($row['client_id'] ?? 'null').'.';
            }
        }
        foreach ($dataset['requests'] ?? [] as $row) {
            foreach (['client_id', 'tailor_id'] as $fk) {
                if (! in_array($row[$fk] ?? null, $userIds, true)) {
                    $issues[] = "requests#{$row['id']}: orphan {$fk} ".($row[$fk] ?? 'null').'.';
                }
            }
            if (! in_array($row['status'] ?? null, self::REQUEST_STATUSES, true)) {
                $issues[] = "requests#{$row['id']}: unknown status [".($row['status'] ?? 'null').'].';
            }
        }
        foreach ($dataset['ratings_reviews'] ?? [] as $row) {
            foreach (['client_id', 'tailor_id'] as $fk) {
                if (! in_array($row[$fk] ?? null, $userIds, true)) {
                    $issues[] = "ratings_reviews#{$row['id']}: orphan {$fk} ".($row[$fk] ?? 'null').'.';
                }
            }
            $stars = $row['stars'] ?? null;
            if (! is_numeric($stars) || $stars < 1 || $stars > 5) {
                $issues[] = "ratings_reviews#{$row['id']}: invalid stars [".($stars ?? 'null').'].';
            }
        }
        foreach ($dataset['gallery_portfolio'] ?? [] as $row) {
            if (! in_array($row['tailor_id'] ?? null, $userIds, true)) {
                $issues[] = "gallery_portfolio#{$row['id']}: orphan tailor_id ".($row['tailor_id'] ?? 'null').'.';
            }
        }
    }

    /** @return array<int, mixed> */
    private function ids(array $rows): array
    {
        return array_values(array_filter(array_map(fn ($r) => $r['id'] ?? null, $rows), fn ($v) => $v !== null));
    }

    /** @param array<int, string> $issues */
    private function checkDuplicates(array $rows, string $column, string $table, array &$issues): void
    {
        $seen = [];
        foreach ($rows as $row) {
            $value = $row[$column] ?? null;
            if ($value === null || $value === '') {
                continue;
            }
            $key = mb_strtolower((string) $value);
            if (isset($seen[$key])) {
                $issues[] = "{$table}: duplicate {$column} [{$value}] (rows {$seen[$key]} and {$row['id']}).";
            } else {
                $seen[$key] = $row['id'] ?? '?';
            }
        }
    }
}
