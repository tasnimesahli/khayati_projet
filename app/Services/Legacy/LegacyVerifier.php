<?php

namespace App\Services\Legacy;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Read-only verification of a migrated Khayati database.
 *
 * Reports table counts and ID ranges, order/request status counts, foreign
 * key orphans, rating-cache accuracy, image-path classification and local
 * file presence, code-sequence safety, and import-map coverage. When a
 * source dataset is supplied it also compares every expected legacy row,
 * checksum, mapped status count, rating average, and image path.
 */
class LegacyVerifier
{
    private const TABLES = [
        'users', 'tailor_profiles', 'client_profiles', 'measurements',
        'tailor_clients', 'orders', 'order_status_history',
        'tailoring_requests', 'reviews', 'portfolio_items',
        'code_sequences', 'legacy_import_map', 'notifications',
    ];

    private const FOREIGN_KEYS = [
        ['tailor_profiles', 'user_id', 'users'],
        ['client_profiles', 'user_id', 'users'],
        ['measurements', 'client_id', 'users'],
        ['tailor_clients', 'tailor_id', 'users'],
        ['tailor_clients', 'linked_user_id', 'users'],
        ['orders', 'tailor_id', 'users'],
        ['orders', 'tailor_client_id', 'tailor_clients'],
        ['order_status_history', 'order_id', 'orders'],
        ['order_status_history', 'changed_by_user_id', 'users'],
        ['tailoring_requests', 'client_id', 'users'],
        ['tailoring_requests', 'tailor_id', 'users'],
        ['reviews', 'client_id', 'users'],
        ['reviews', 'tailor_id', 'users'],
        ['portfolio_items', 'tailor_id', 'users'],
    ];

    public function __construct(private readonly LegacyImporter $importer) {}

    /**
     * @param  array<string, mixed>|null  $dataset
     * @return array<string, mixed>
     */
    public function verify(?string $source = null, ?array $dataset = null, bool $checkFiles = true): array
    {
        $issues = [];
        $warnings = [];
        $tables = [];

        foreach (self::TABLES as $table) {
            $aggregate = DB::table($table)->selectRaw('COUNT(*) as total, MIN(id) as min_id, MAX(id) as max_id')->first();
            $tables[$table] = [
                'rows' => (int) $aggregate->total,
                'min_id' => $aggregate->min_id === null ? null : (int) $aggregate->min_id,
                'max_id' => $aggregate->max_id === null ? null : (int) $aggregate->max_id,
            ];
        }

        $statuses = [
            'orders' => DB::table('orders')->selectRaw('status, COUNT(*) as total')->groupBy('status')
                ->pluck('total', 'status')->map(fn ($v) => (int) $v)->all(),
            'tailoring_requests' => DB::table('tailoring_requests')->selectRaw('status, COUNT(*) as total')->groupBy('status')
                ->pluck('total', 'status')->map(fn ($v) => (int) $v)->all(),
        ];

        $orphans = [];
        foreach (self::FOREIGN_KEYS as [$table, $column, $references]) {
            $count = DB::table($table)
                ->leftJoin($references, "{$table}.{$column}", '=', "{$references}.id")
                ->whereNotNull("{$table}.{$column}")
                ->whereNull("{$references}.id")
                ->count();
            $orphans["{$table}.{$column}"] = $count;
            if ($count > 0) {
                $issues[] = "Foreign-key orphans: {$table}.{$column} has {$count} row(s) without a {$references} parent.";
            }
        }

        $ratingMismatches = [];
        $ratingAverages = [];
        foreach (DB::table('tailor_profiles')->get(['id', 'user_id', 'average_rating', 'reviews_count']) as $profile) {
            $aggregate = DB::table('reviews')->where('tailor_id', $profile->user_id)
                ->selectRaw('COUNT(*) as total, AVG(stars) as average')->first();
            $expectedAverage = $aggregate->total > 0 ? round((float) $aggregate->average, 2) : null;
            $ratingAverages[(string) $profile->user_id] = [
                'reviews' => (int) $aggregate->total,
                'average' => $expectedAverage,
            ];
            $cachedAverage = $profile->average_rating === null ? null : round((float) $profile->average_rating, 2);
            if ((int) $profile->reviews_count !== (int) $aggregate->total || $cachedAverage !== $expectedAverage) {
                $ratingMismatches[] = (int) $profile->id;
                $issues[] = "Rating cache mismatch for tailor_profiles#{$profile->id}: cached {$profile->reviews_count}/".($cachedAverage ?? 'null').", actual {$aggregate->total}/".($expectedAverage ?? 'null').'.';
            }
        }

        $images = $this->verifyImages($checkFiles, $issues);
        $codeSequence = $this->verifyCodeSequence($issues);

        $importMap = DB::table('legacy_import_map')
            ->selectRaw('source, entity, COUNT(*) as total')
            ->groupBy('source', 'entity')
            ->get()
            ->mapWithKeys(fn ($row) => ["{$row->source}:{$row->entity}" => (int) $row->total])
            ->all();

        $expected = null;
        if ($source !== null && $dataset !== null) {
            $expected = $this->verifyExpected($source, $dataset, $issues, $warnings);
        } elseif ($source !== null || $dataset !== null) {
            $issues[] = 'Source and dataset must be supplied together for expected-data verification.';
        }

        return [
            'ok' => $issues === [],
            'tables' => $tables,
            'statuses' => $statuses,
            'foreign_key_orphans' => $orphans,
            'rating_averages_by_tailor_user_id' => $ratingAverages,
            'rating_cache_mismatches' => $ratingMismatches,
            'images' => $images,
            'code_sequence' => $codeSequence,
            'import_map' => $importMap,
            'expected' => $expected,
            'issues' => array_values(array_unique($issues)),
            'warnings' => array_values(array_unique($warnings)),
        ];
    }

    /** @param array<int, string> $issues */
    private function verifyImages(bool $checkFiles, array &$issues): array
    {
        $summary = ['external' => 0, 'local' => 0, 'missing_local' => [], 'paths' => []];
        $paths = [];

        foreach (DB::table('users')->whereNotNull('avatar_path')->get(['id', 'avatar_path']) as $row) {
            $paths[] = ['owner' => 'users#'.$row->id, 'field' => 'avatar_path', 'path' => $row->avatar_path, 'kind' => 'avatar'];
        }
        foreach (DB::table('portfolio_items')->get(['id', 'image_path']) as $row) {
            $paths[] = ['owner' => 'portfolio_items#'.$row->id, 'field' => 'image_path', 'path' => $row->image_path, 'kind' => 'portfolio'];
        }
        foreach (DB::table('tailoring_requests')->whereNotNull('ai_image_path')->get(['id', 'ai_image_path']) as $row) {
            // Preserved legacy column only; classify it but do not require a
            // file for a feature that is intentionally not implemented.
            $paths[] = ['owner' => 'tailoring_requests#'.$row->id, 'field' => 'ai_image_path', 'path' => $row->ai_image_path, 'kind' => 'ai'];
        }

        foreach ($paths as $item) {
            $external = (bool) preg_match('#^https?://#i', (string) $item['path']);
            $exists = null;
            if ($external) {
                $summary['external']++;
            } else {
                $summary['local']++;
                if ($checkFiles && $item['kind'] !== 'ai') {
                    $exists = $item['kind'] === 'portfolio' && str_starts_with((string) $item['path'], 'images/')
                        ? is_file(public_path((string) $item['path']))
                        : Storage::disk('public')->exists((string) $item['path']);
                    if (! $exists) {
                        $summary['missing_local'][] = $item['owner'].' '.$item['field'].' ['.$item['path'].']';
                        $issues[] = 'Missing local image file for '.$item['owner'].' ['.$item['path'].'].';
                    }
                }
            }
            $summary['paths'][] = array_merge($item, ['external' => $external, 'exists' => $exists]);
        }

        return $summary;
    }

    /** @param array<int, string> $issues */
    private function verifyCodeSequence(array &$issues): array
    {
        $max = 0;
        foreach (DB::table('orders')->get(['order_code', 'tracking_code']) as $order) {
            foreach ([$order->order_code, $order->tracking_code] as $code) {
                if (preg_match('/^(?:KHY|TRK)-(\d+)/', (string) $code, $matches)) {
                    $max = max($max, (int) $matches[1]);
                }
            }
        }
        $next = DB::table('code_sequences')->where('sequence_key', 'order_code')->value('next_value');
        $next = $next === null ? null : (int) $next;
        if ($max > 0 && ($next === null || $next <= $max)) {
            $issues[] = "Code sequence next_value [".($next ?? 'missing')."] must be greater than the largest imported code number [{$max}].";
        }

        return ['largest_code_number' => $max, 'next_value' => $next];
    }

    /**
     * @param  array<int, string>  $issues
     * @param  array<int, string>  $warnings
     * @return array<string, mixed>
     */
    private function verifyExpected(string $source, array $dataset, array &$issues, array &$warnings): array
    {
        $analysis = $this->importer->analyze($source, $dataset);
        foreach ($analysis['issues'] as $issue) {
            $issues[] = 'Source dataset issue: '.$issue;
        }
        $warnings = array_merge($warnings, $analysis['warnings']);

        $expectedCounts = [];
        $mappedCounts = [];
        $idRanges = [];
        foreach ($this->importer->expectedEntities($source, $dataset) as [$entity, $legacyId, $row]) {
            $expectedCounts[$entity] = ($expectedCounts[$entity] ?? 0) + 1;
            $map = DB::table('legacy_import_map')->where('source', $source)->where('entity', $entity)
                ->where('legacy_id', (string) $legacyId)->first();
            if (! $map || $map->new_id === null) {
                $issues[] = "Missing import map for {$source} {$entity} legacy id [{$legacyId}].";
                continue;
            }
            if ($map->row_checksum !== LegacyImporter::rowChecksum($row)) {
                $issues[] = "Checksum mismatch for {$source} {$entity} legacy id [{$legacyId}].";
            }
            $table = LegacyImporter::ENTITY_TABLES[$entity];
            if (! DB::table($table)->where('id', $map->new_id)->exists()) {
                $issues[] = "Imported {$entity} legacy id [{$legacyId}] points to missing {$table}#{$map->new_id}.";
                continue;
            }
            $mappedCounts[$entity] = ($mappedCounts[$entity] ?? 0) + 1;
            $idRanges[$entity]['legacy_min'] = min($idRanges[$entity]['legacy_min'] ?? (int) $legacyId, (int) $legacyId);
            $idRanges[$entity]['legacy_max'] = max($idRanges[$entity]['legacy_max'] ?? (int) $legacyId, (int) $legacyId);
            $idRanges[$entity]['new_min'] = min($idRanges[$entity]['new_min'] ?? (int) $map->new_id, (int) $map->new_id);
            $idRanges[$entity]['new_max'] = max($idRanges[$entity]['new_max'] ?? (int) $map->new_id, (int) $map->new_id);
        }

        $expectedStatuses = ['orders' => [], 'tailoring_requests' => []];
        if ($source === 'repo') {
            foreach ($dataset['commandes'] ?? [] as $row) {
                $status = LegacyImporter::normalizeOrderStatus($row['status'] ?? null);
                if ($status) {
                    $expectedStatuses['orders'][$status] = ($expectedStatuses['orders'][$status] ?? 0) + 1;
                }
            }
            $actual = $this->mappedStatusCounts($source, 'orders');
            ksort($actual);
            ksort($expectedStatuses['orders']);
            if ($actual !== $expectedStatuses['orders']) {
                $issues[] = 'Mapped order status counts do not match the source dataset.';
            }
        } else {
            foreach ($dataset['requests'] ?? [] as $row) {
                $status = LegacyImporter::normalizeRequestStatus($row['status'] ?? null);
                if ($status) {
                    $expectedStatuses['tailoring_requests'][$status] = ($expectedStatuses['tailoring_requests'][$status] ?? 0) + 1;
                }
            }
            $actual = $this->mappedStatusCounts($source, 'tailoring_requests');
            ksort($actual);
            ksort($expectedStatuses['tailoring_requests']);
            if ($actual !== $expectedStatuses['tailoring_requests']) {
                $issues[] = 'Mapped request status counts do not match the source dataset.';
            }
            $this->verifyExpectedRatings($dataset, $issues);
        }

        $this->verifyExpectedImages($source, $dataset, $issues);

        return [
            'source' => $source,
            'expected_counts' => $expectedCounts,
            'mapped_counts' => $mappedCounts,
            'id_ranges' => $idRanges,
            'expected_statuses' => $expectedStatuses,
        ];
    }

    /** @return array<string, int> */
    private function mappedStatusCounts(string $source, string $entity): array
    {
        $table = LegacyImporter::ENTITY_TABLES[$entity];

        return DB::table('legacy_import_map')
            ->join($table, "{$table}.id", '=', 'legacy_import_map.new_id')
            ->where('legacy_import_map.source', $source)
            ->where('legacy_import_map.entity', $entity)
            ->selectRaw("{$table}.status as status, COUNT(*) as total")
            ->groupBy("{$table}.status")
            ->pluck('total', 'status')
            ->map(fn ($v) => (int) $v)
            ->all();
    }

    /** @param array<int, string> $issues */
    private function verifyExpectedRatings(array $dataset, array &$issues): void
    {
        $grouped = [];
        foreach ($dataset['ratings_reviews'] ?? [] as $row) {
            $grouped[(string) $row['tailor_id']][] = (int) $row['stars'];
        }
        foreach ($grouped as $legacyTailorId => $stars) {
            $newTailorId = DB::table('legacy_import_map')->where('source', 'zip')->where('entity', 'users')
                ->where('legacy_id', $legacyTailorId)->value('new_id');
            $profile = $newTailorId ? DB::table('tailor_profiles')->where('user_id', $newTailorId)->first() : null;
            if (! $profile) {
                $issues[] = "Missing tailor profile for legacy tailor [{$legacyTailorId}] during rating verification.";
                continue;
            }
            $expectedAverage = round(array_sum($stars) / count($stars), 2);
            if ((int) $profile->reviews_count !== count($stars)
                || round((float) $profile->average_rating, 2) !== $expectedAverage) {
                $issues[] = "Expected rating mismatch for legacy tailor [{$legacyTailorId}].";
            }
        }
    }

    /** @param array<int, string> $issues */
    private function verifyExpectedImages(string $source, array $dataset, array &$issues): void
    {
        $checks = [];
        if ($source === 'repo') {
            foreach ($dataset['tailors'] ?? [] as $row) {
                $checks[] = ['users', $row['id'], 'users', 'avatar_path', LegacyImporter::mapImagePath($row['avatar'] ?? null, 'avatar')];
            }
            foreach ($dataset['portfolio_images'] ?? [] as $row) {
                $checks[] = ['portfolio_items', $row['id'], 'portfolio_items', 'image_path', LegacyImporter::mapImagePath($row['image_path'] ?? null, 'portfolio')];
            }
        } else {
            foreach ($dataset['tailor_profiles'] ?? [] as $row) {
                $checks[] = ['users', $row['user_id'], 'users', 'avatar_path', LegacyImporter::mapImagePath($row['profile_picture'] ?? null, 'avatar')];
            }
            foreach ($dataset['gallery_portfolio'] ?? [] as $row) {
                $checks[] = ['portfolio_items', $row['id'], 'portfolio_items', 'image_path', LegacyImporter::mapImagePath($row['image_path'] ?? null, 'portfolio')];
            }
            foreach ($dataset['requests'] ?? [] as $row) {
                $checks[] = ['tailoring_requests', $row['id'], 'tailoring_requests', 'ai_image_path', LegacyImporter::mapImagePath($row['ai_image_path'] ?? null, 'ai')];
            }
        }

        foreach ($checks as [$entity, $legacyId, $table, $column, $expected]) {
            $newId = DB::table('legacy_import_map')->where('source', $source)->where('entity', $entity)
                ->where('legacy_id', (string) $legacyId)->value('new_id');
            $actual = $newId ? DB::table($table)->where('id', $newId)->value($column) : null;
            if ($actual !== $expected) {
                $issues[] = "Image path mismatch for {$entity} legacy id [{$legacyId}]: expected [".($expected ?? 'null').'], found ['.($actual ?? 'null').'].';
            }
        }
    }
}
