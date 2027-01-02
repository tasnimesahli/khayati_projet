<?php

namespace App\Services\Legacy;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Verified importer for the two legacy Khayati schemas.
 *
 * Input is a JSON export shaped as { "table_name": [ {column: value} ] }.
 * Analysis never writes. Actual importing is transactional, refuses
 * production, requires an explicit force acknowledgement, refuses a target
 * containing unmapped application rows, and refuses the whole dataset when
 * any row is orphaned, invalid, or in conflict. Nothing is silently dropped
 * or merged: legacy IDs are preserved when free and every imported entity is
 * recorded in legacy_import_map, which also makes a re-run idempotent.
 */
class LegacyImporter
{
    /** Legacy table => new table(s), per source. */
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

    /** Import-map entity => physical target table. */
    public const ENTITY_TABLES = [
        'users' => 'users',
        'tailor_profiles' => 'tailor_profiles',
        'client_profiles' => 'client_profiles',
        'measurements' => 'measurements',
        'tailor_clients' => 'tailor_clients',
        'orders' => 'orders',
        'order_status_history' => 'order_status_history',
        'tailoring_requests' => 'tailoring_requests',
        'reviews' => 'reviews',
        'portfolio_items' => 'portfolio_items',
    ];

    private const KNOWN_COLUMNS = [
        'repo' => [
            'tailors' => ['id', 'username', 'password', 'fullname', 'city', 'specialty', 'email', 'phone', 'shop', 'description', 'avatar', 'created_at', 'updated_at'],
            'clients' => ['id', 'tailor_id', 'name', 'phone', 'email', 'address', 'gender', 'shoulders', 'chest', 'waist', 'hips', 'sleeves', 'neck', 'total_length', 'measurements', 'notes', 'created_at', 'updated_at'],
            'commandes' => ['id', 'tailor_id', 'client_id', 'order_code', 'tracking_code', 'clothing_type', 'description', 'measurements', 'status', 'comment', 'price', 'advance_payment', 'balance', 'delivery_date', 'created_at', 'updated_at'],
            'portfolio_images' => ['id', 'tailor_id', 'image_path', 'caption', 'created_at', 'updated_at'],
        ],
        'zip' => [
            'users' => ['id', 'name', 'email', 'password', 'role', 'phone', 'created_at', 'updated_at'],
            'tailor_profiles' => ['id', 'user_id', 'bio', 'city', 'specialty', 'profile_picture', 'created_at', 'updated_at'],
            'client_profiles' => ['id', 'user_id', 'address', 'gender', 'created_at', 'updated_at'],
            'measurements' => ['id', 'client_id', 'chest', 'waist', 'hips', 'shoulders', 'sleeve', 'neck', 'length', 'notes', 'created_at', 'updated_at'],
            'requests' => ['id', 'client_id', 'tailor_id', 'description', 'status', 'ai_image_path', 'created_at', 'updated_at'],
            'ratings_reviews' => ['id', 'client_id', 'tailor_id', 'stars', 'comment', 'created_at', 'updated_at'],
            'gallery_portfolio' => ['id', 'tailor_id', 'image_path', 'title', 'description', 'created_at', 'updated_at'],
        ],
    ];

    private const REQUIRED = [
        'repo' => [
            'tailors' => ['id', 'username', 'password', 'fullname', 'city', 'specialty', 'email', 'phone', 'shop'],
            'clients' => ['id', 'tailor_id', 'name'],
            'commandes' => ['id', 'tailor_id', 'client_id', 'order_code', 'tracking_code', 'clothing_type', 'status', 'price', 'advance_payment'],
            'portfolio_images' => ['id', 'tailor_id', 'image_path'],
        ],
        'zip' => [
            'users' => ['id', 'name', 'email', 'password', 'role'],
            'tailor_profiles' => ['id', 'user_id', 'city'],
            'client_profiles' => ['id', 'user_id'],
            'measurements' => ['id', 'client_id'],
            'requests' => ['id', 'client_id', 'tailor_id', 'description', 'status'],
            'ratings_reviews' => ['id', 'client_id', 'tailor_id', 'stars'],
            'gallery_portfolio' => ['id', 'tailor_id', 'image_path'],
        ],
    ];

    /** @var array<string, array<string, int>> entity => legacy id => new id */
    private array $idMap = [];

    /** @var array<string, int> */
    private array $imported = [];

    /** @var array<string, int> */
    private array $skipped = [];

    /**
     * Analyze a dataset without writing anything.
     *
     * @param  array<string, mixed>  $dataset
     * @return array{source: string, tables: array<string, array{legacy_table: string, rows: int, mapped_to: string}>, issues: array<int, string>, warnings: array<int, string>, image_mappings: array<int, array<string, mixed>>, total_rows: int}
     */
    public function analyze(string $source, array $dataset): array
    {
        if (! isset(self::MAPPINGS[$source])) {
            throw new \InvalidArgumentException("Unknown legacy source [{$source}]. Use repo or zip.");
        }

        $issues = [];
        $warnings = [];
        $imageMappings = [];
        $tables = [];
        $total = 0;

        foreach (self::MAPPINGS[$source] as $legacyTable => $mappedTo) {
            if (! array_key_exists($legacyTable, $dataset)) {
                $warnings[] = "Legacy table [{$legacyTable}] is absent from the export; treated as empty.";
            }
            $rows = $dataset[$legacyTable] ?? [];
            if (! is_array($rows)) {
                $issues[] = "Legacy table [{$legacyTable}] must be an array of row objects.";
                $rows = [];
            }
            $tables[$mappedTo] = ['legacy_table' => $legacyTable, 'rows' => count($rows), 'mapped_to' => $mappedTo];
            $total += count($rows);
            $this->checkTableShape($source, $legacyTable, $rows, $issues);
        }
        foreach (array_keys($dataset) as $table) {
            if (! isset(self::MAPPINGS[$source][$table])) {
                $issues[] = "Unknown legacy table [{$table}] for source [{$source}]: not mapped, needs manual review.";
            }
        }

        if ($source === 'repo') {
            $this->checkRepo($dataset, $issues, $warnings, $imageMappings);
        } else {
            $this->checkZip($dataset, $issues, $warnings, $imageMappings);
        }

        return [
            'source' => $source,
            'tables' => $tables,
            'issues' => array_values(array_unique($issues)),
            'warnings' => array_values(array_unique($warnings)),
            'image_mappings' => $imageMappings,
            'total_rows' => $total,
        ];
    }

    /**
     * Import a dataset transactionally.
     *
     * Options:
     *  - force (bool, required): explicit acknowledgement that the target is
     *    an empty/staging database prepared for migration.
     *  - preserve_ids (bool, default true): keep legacy IDs when free.
     *  - assets_root (?string): directory containing legacy local image files.
     *  - copy_images (bool): copy local images to their mapped destinations.
     *
     * @param  array<string, mixed>  $dataset
     * @param  array{force?: bool, preserve_ids?: bool, assets_root?: ?string, copy_images?: bool}  $options
     * @return array<string, mixed>
     */
    public function import(string $source, array $dataset, array $options = []): array
    {
        $report = $this->analyze($source, $dataset);

        if (app()->environment('production')) {
            throw new LegacyImportException('Legacy importing is refused in production. Use a staging database and the documented cutover runbook.', $report);
        }
        if (! ($options['force'] ?? false)) {
            throw new LegacyImportException('Actual importing requires --force to acknowledge an empty/staging target database.', $report);
        }
        if ($report['issues'] !== []) {
            throw new LegacyImportException('Legacy import refused: resolve every reported issue first; nothing was written.', $report);
        }

        $preserveIds = $options['preserve_ids'] ?? true;
        $assetsRoot = $options['assets_root'] ?? null;
        $copyImages = (bool) ($options['copy_images'] ?? false);
        if ($copyImages && ! $assetsRoot) {
            throw new LegacyImportException('--copy-images requires --assets-root=<legacy files directory>.', $report);
        }

        $preflightIssues = $this->preflight($source, $dataset, $report, $assetsRoot, $copyImages);
        if ($preflightIssues !== []) {
            $report['issues'] = $preflightIssues;
            throw new LegacyImportException('Legacy import refused by target preflight; nothing was written.', $report);
        }

        // Files are copied before the DB transaction: destinations are never
        // overwritten with different content, and a later DB rollback can
        // only leave harmless, re-usable copies behind (documented runbook).
        $copiedImages = $copyImages ? $this->copyImages($report['image_mappings'], (string) $assetsRoot) : [];

        $this->idMap = [];
        $this->imported = [];
        $this->skipped = [];
        $this->loadExistingMaps($source, $dataset);

        try {
            DB::transaction(function () use ($source, $dataset, $preserveIds) {
                if ($source === 'repo') {
                    $this->importRepo($dataset, $preserveIds);
                } else {
                    $this->importZip($dataset, $preserveIds);
                }
                $this->advanceCodeSequence();
                $this->recomputeRatingCaches();
            });
        } catch (\Throwable $e) {
            throw new LegacyImportException('Legacy import rolled back: '.$e->getMessage(), $report);
        }

        return array_merge($report, [
            'imported' => $this->imported,
            'skipped' => $this->skipped,
            'id_map' => $this->idMap,
            'copied_images' => $copiedImages,
            'code_sequence_next' => (int) (DB::table('code_sequences')->where('sequence_key', 'order_code')->value('next_value') ?? 1),
        ]);
    }

    public static function normalizeOrderStatus(mixed $status): ?string
    {
        if (! is_string($status) && ! is_numeric($status)) {
            return null;
        }
        $key = Str::of((string) $status)->ascii()->lower()->replace(['-', '_'], ' ')->squish()->toString();

        return match ($key) {
            'pending', 'a faire', 'todo', 'to do' => 'pending',
            'in progress', 'en cours' => 'in_progress',
            'completed', 'complete', 'termine', 'pret', 'ready' => 'completed',
            'delivered', 'livre', 'livree' => 'delivered',
            default => null,
        };
    }

    public static function normalizeRequestStatus(mixed $status): ?string
    {
        $key = is_scalar($status) ? Str::lower(trim((string) $status)) : '';

        return in_array($key, ['pending', 'accepted', 'declined'], true) ? $key : null;
    }

    public static function normalizeGender(mixed $gender): ?string
    {
        if ($gender === null || $gender === '') {
            return null;
        }
        $key = Str::of((string) $gender)->ascii()->lower()->squish()->toString();

        return match ($key) {
            'f', 'female', 'femme' => 'female',
            'm', 'male', 'homme' => 'male',
            'other', 'autre' => 'other',
            'prefer not say', 'prefer_not_say' => 'prefer_not_say',
            default => null,
        };
    }

    /**
     * Deterministic legacy image path mapping. External URLs are preserved
     * verbatim; local paths are normalized to Laravel storage conventions.
     */
    public static function mapImagePath(?string $path, string $kind = 'portfolio'): ?string
    {
        if ($path === null || trim($path) === '') {
            return null;
        }
        $path = trim($path);
        if (preg_match('#^https?://#i', $path)) {
            return $path;
        }

        $normalized = ltrim(str_replace('\\', '/', $path), '/');
        $normalized = preg_replace('#^\./#', '', $normalized);
        $normalized = preg_replace('#^(public|storage)/#', '', $normalized);

        if ($kind === 'avatar') {
            if ($normalized === 'front_end/images/tailor_avatar.jpg') {
                return 'avatars/tailor-avatar.jpg';
            }
            $normalized = preg_replace('#^(back_end/)?uploads/avatars/#', 'avatars/', $normalized);
            $normalized = preg_replace('#^uploads/#', 'avatars/', $normalized);

            return $normalized;
        }

        if ($kind === 'ai') {
            $normalized = preg_replace('#^(back_end/)?uploads/#', '', $normalized);

            return $normalized;
        }

        $normalized = preg_replace('#^(back_end/)?uploads/portfolio/#', 'portfolio/', $normalized);
        $normalized = preg_replace('#^front_end/images/#', 'images/', $normalized);
        if (str_starts_with($normalized, 'uploads/')) {
            $normalized = 'portfolio/'.basename($normalized);
        }

        return $normalized;
    }

    public static function rowChecksum(array $row): string
    {
        $canonical = $row;
        ksort($canonical);

        return hash('sha256', json_encode($canonical, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }

    // ------------------------------------------------------------------
    // Analysis helpers
    // ------------------------------------------------------------------

    /** @param array<int, string> $issues */
    private function checkTableShape(string $source, string $table, array $rows, array &$issues): void
    {
        $seenIds = [];
        foreach ($rows as $index => $row) {
            if (! is_array($row)) {
                $issues[] = "{$table}[{$index}]: row must be an object.";
                continue;
            }
            foreach (self::REQUIRED[$source][$table] as $field) {
                if (! array_key_exists($field, $row) || $row[$field] === null || $row[$field] === '') {
                    $issues[] = "{$table}#".($row['id'] ?? $index).": missing required field [{$field}].";
                }
            }
            foreach (array_keys($row) as $column) {
                if (! in_array($column, self::KNOWN_COLUMNS[$source][$table], true)) {
                    $issues[] = "{$table}#".($row['id'] ?? $index).": unknown column [{$column}] would not be imported; manual review required.";
                }
            }
            $id = $row['id'] ?? null;
            if (! $this->isPositiveId($id)) {
                $issues[] = "{$table}[{$index}]: id must be a positive integer.";
            } elseif (isset($seenIds[(string) $id])) {
                $issues[] = "{$table}: duplicate id [{$id}].";
            } else {
                $seenIds[(string) $id] = true;
            }
            foreach (['created_at', 'updated_at'] as $field) {
                if (! empty($row[$field]) && strtotime((string) $row[$field]) === false) {
                    $issues[] = "{$table}#{$id}: invalid {$field} date.";
                }
            }
        }
    }

    private function checkRepo(array $dataset, array &$issues, array &$warnings, array &$imageMappings): void
    {
        $tailors = $this->rows($dataset, 'tailors');
        $clients = $this->rows($dataset, 'clients');
        $tailorIds = $this->ids($tailors);
        $clientById = collect($clients)->keyBy(fn ($r) => (string) ($r['id'] ?? ''));

        $this->checkDuplicates($tailors, 'email', 'tailors', $issues);
        $this->checkDuplicates($tailors, 'username', 'tailors', $issues);
        foreach ($tailors as $row) {
            $this->checkAccountFields('tailors', $row, $issues, true);
            $this->checkLength('tailors', $row, 'fullname', 120, $issues);
            $this->checkLength('tailors', $row, 'shop', 150, $issues);
            $this->checkLength('tailors', $row, 'city', 100, $issues);
            $this->checkLength('tailors', $row, 'specialty', 150, $issues);
            $this->checkCity('tailors', $row, $warnings);
            $this->recordImageMapping($imageMappings, $issues, 'tailors', $row, 'avatar', 'avatar');
        }

        foreach ($clients as $row) {
            if (! in_array((string) ($row['tailor_id'] ?? ''), $tailorIds, true)) {
                $issues[] = "clients#{$row['id']}: orphan tailor_id ".($row['tailor_id'] ?? 'null').'.';
            }
            $this->checkLength('clients', $row, 'name', 120, $issues);
            $this->checkLength('clients', $row, 'phone', 30, $issues);
            if (! empty($row['email']) && ! filter_var($row['email'], FILTER_VALIDATE_EMAIL)) {
                $issues[] = "clients#{$row['id']}: invalid email.";
            }
            if (! empty($row['gender']) && self::normalizeGender($row['gender']) === null) {
                $issues[] = "clients#{$row['id']}: unknown gender [{$row['gender']}].";
            }
            foreach (['shoulders', 'chest', 'waist', 'hips', 'sleeves', 'neck', 'total_length'] as $field) {
                $this->checkLength('clients', $row, $field, 50, $issues);
            }
        }

        $this->checkDuplicates($this->rows($dataset, 'commandes'), 'order_code', 'commandes', $issues);
        $this->checkDuplicates($this->rows($dataset, 'commandes'), 'tracking_code', 'commandes', $issues);
        foreach ($this->rows($dataset, 'commandes') as $row) {
            if (! in_array((string) ($row['tailor_id'] ?? ''), $tailorIds, true)) {
                $issues[] = "commandes#{$row['id']}: orphan tailor_id ".($row['tailor_id'] ?? 'null').'.';
            }
            $client = $clientById->get((string) ($row['client_id'] ?? ''));
            if (! $client) {
                $issues[] = "commandes#{$row['id']}: orphan client_id ".($row['client_id'] ?? 'null').'.';
            } elseif ((string) ($client['tailor_id'] ?? '') !== (string) ($row['tailor_id'] ?? '')) {
                $issues[] = "commandes#{$row['id']}: client card belongs to a different tailor.";
            }
            $status = self::normalizeOrderStatus($row['status'] ?? null);
            if ($status === null) {
                $issues[] = "commandes#{$row['id']}: unknown status [".($row['status'] ?? 'null').'].';
            } elseif (! in_array($row['status'], ['Pending', 'In Progress', 'Completed', 'Delivered', 'pending', 'in_progress', 'completed', 'delivered'], true)) {
                $warnings[] = "commandes#{$row['id']}: legacy status [{$row['status']}] maps to [{$status}].";
            }
            $this->checkLength('commandes', $row, 'order_code', 20, $issues);
            $this->checkLength('commandes', $row, 'tracking_code', 32, $issues);
            $this->checkLength('commandes', $row, 'clothing_type', 150, $issues);
            foreach (['price', 'advance_payment'] as $field) {
                if (! is_numeric($row[$field] ?? null) || (float) $row[$field] < 0) {
                    $issues[] = "commandes#{$row['id']}: {$field} must be a non-negative number.";
                }
            }
            if (is_numeric($row['price'] ?? null) && is_numeric($row['advance_payment'] ?? null)
                && (float) $row['advance_payment'] > (float) $row['price']) {
                $issues[] = "commandes#{$row['id']}: advance_payment exceeds price.";
            }
            if (! empty($row['delivery_date']) && strtotime((string) $row['delivery_date']) === false) {
                $issues[] = "commandes#{$row['id']}: invalid delivery_date.";
            }
        }

        foreach ($this->rows($dataset, 'portfolio_images') as $row) {
            if (! in_array((string) ($row['tailor_id'] ?? ''), $tailorIds, true)) {
                $issues[] = "portfolio_images#{$row['id']}: orphan tailor_id ".($row['tailor_id'] ?? 'null').' (preserve file, resolve manually).';
            }
            $this->checkLength('portfolio_images', $row, 'caption', 255, $issues);
            $this->recordImageMapping($imageMappings, $issues, 'portfolio_images', $row, 'image_path', 'portfolio');
        }
    }

    private function checkZip(array $dataset, array &$issues, array &$warnings, array &$imageMappings): void
    {
        $users = $this->rows($dataset, 'users');
        $userById = collect($users)->keyBy(fn ($r) => (string) ($r['id'] ?? ''));
        $this->checkDuplicates($users, 'email', 'users', $issues);

        foreach ($users as $row) {
            $this->checkAccountFields('users', $row, $issues, false);
            $this->checkLength('users', $row, 'name', 120, $issues);
            if (! in_array($row['role'] ?? null, ['client', 'tailor'], true)) {
                $issues[] = "users#{$row['id']}: unknown role [".($row['role'] ?? 'null').'].';
            }
        }

        $this->checkDuplicates($this->rows($dataset, 'tailor_profiles'), 'user_id', 'tailor_profiles', $issues);
        foreach ($this->rows($dataset, 'tailor_profiles') as $row) {
            $this->checkUserReference('tailor_profiles', $row, 'user_id', 'tailor', $userById, $issues);
            $this->checkLength('tailor_profiles', $row, 'city', 100, $issues);
            $this->checkLength('tailor_profiles', $row, 'specialty', 150, $issues);
            $this->checkCity('tailor_profiles', $row, $warnings);
            $this->recordImageMapping($imageMappings, $issues, 'tailor_profiles', $row, 'profile_picture', 'avatar');
        }

        $this->checkDuplicates($this->rows($dataset, 'client_profiles'), 'user_id', 'client_profiles', $issues);
        foreach ($this->rows($dataset, 'client_profiles') as $row) {
            $this->checkUserReference('client_profiles', $row, 'user_id', 'client', $userById, $issues);
            if (! empty($row['gender']) && self::normalizeGender($row['gender']) === null) {
                $issues[] = "client_profiles#{$row['id']}: unknown gender [{$row['gender']}].";
            }
        }

        $this->checkDuplicates($this->rows($dataset, 'measurements'), 'client_id', 'measurements', $issues);
        foreach ($this->rows($dataset, 'measurements') as $row) {
            $this->checkUserReference('measurements', $row, 'client_id', 'client', $userById, $issues);
            foreach (['chest', 'waist', 'hips', 'shoulders', 'sleeve', 'neck', 'length'] as $field) {
                if (isset($row[$field]) && $row[$field] !== '' && $row[$field] !== null
                    && (! is_numeric($row[$field]) || (float) $row[$field] <= 0 || (float) $row[$field] >= 400)) {
                    $issues[] = "measurements#{$row['id']}: {$field} must be a number of centimetres between 0 and 400.";
                }
            }
        }

        foreach ($this->rows($dataset, 'requests') as $row) {
            $this->checkUserReference('requests', $row, 'client_id', 'client', $userById, $issues);
            $this->checkUserReference('requests', $row, 'tailor_id', 'tailor', $userById, $issues);
            if ((string) ($row['client_id'] ?? '') === (string) ($row['tailor_id'] ?? '')) {
                $issues[] = "requests#{$row['id']}: client and tailor must be different users.";
            }
            if (self::normalizeRequestStatus($row['status'] ?? null) === null) {
                $issues[] = "requests#{$row['id']}: unknown status [".($row['status'] ?? 'null').'].';
            }
            if (! empty($row['ai_image_path'])) {
                $warnings[] = "requests#{$row['id']}: ai_image_path is preserved as a column only; no AI feature is imported.";
                $this->recordImageMapping($imageMappings, $issues, 'requests', $row, 'ai_image_path', 'ai');
            }
        }

        $reviewPairs = [];
        foreach ($this->rows($dataset, 'ratings_reviews') as $row) {
            $this->checkUserReference('ratings_reviews', $row, 'client_id', 'client', $userById, $issues);
            $this->checkUserReference('ratings_reviews', $row, 'tailor_id', 'tailor', $userById, $issues);
            $stars = $row['stars'] ?? null;
            if (! is_numeric($stars) || (float) $stars !== (float) (int) $stars || $stars < 1 || $stars > 5) {
                $issues[] = "ratings_reviews#{$row['id']}: invalid stars [".($stars ?? 'null').'].';
            }
            $pair = ($row['client_id'] ?? '?').':'.($row['tailor_id'] ?? '?');
            $reviewPairs[$pair] = ($reviewPairs[$pair] ?? 0) + 1;
        }
        foreach ($reviewPairs as $pair => $count) {
            if ($count > 1) {
                $warnings[] = "ratings_reviews: {$count} legacy reviews for client:tailor [{$pair}] will all be preserved.";
            }
        }

        foreach ($this->rows($dataset, 'gallery_portfolio') as $row) {
            $this->checkUserReference('gallery_portfolio', $row, 'tailor_id', 'tailor', $userById, $issues);
            $this->checkLength('gallery_portfolio', $row, 'title', 150, $issues);
            $this->recordImageMapping($imageMappings, $issues, 'gallery_portfolio', $row, 'image_path', 'portfolio');
        }
    }

    private function checkAccountFields(string $table, array $row, array &$issues, bool $usernameRequired): void
    {
        if (! filter_var($row['email'] ?? null, FILTER_VALIDATE_EMAIL)) {
            $issues[] = "{$table}#{$row['id']}: invalid email.";
        }
        $this->checkLength($table, $row, 'email', 255, $issues);
        $this->checkLength($table, $row, 'phone', 30, $issues);
        if ($usernameRequired) {
            $this->checkLength($table, $row, 'username', 50, $issues);
        }
        $password = (string) ($row['password'] ?? '');
        if (! preg_match('/^\$2[aby]\$\d{2}\$[.\/A-Za-z0-9]{53}$/', $password)
            && ! preg_match('/^\$argon2(i|id)\$/', $password)) {
            $issues[] = "{$table}#{$row['id']}: password is not a recognized bcrypt/Argon hash; refusing to import a possible plaintext credential.";
        }
    }

    private function checkUserReference(string $table, array $row, string $field, string $role, $userById, array &$issues): void
    {
        $user = $userById->get((string) ($row[$field] ?? ''));
        if (! $user) {
            $issues[] = "{$table}#{$row['id']}: orphan {$field} ".($row[$field] ?? 'null').'.';
        } elseif (($user['role'] ?? null) !== $role) {
            $issues[] = "{$table}#{$row['id']}: {$field} does not reference a {$role} account.";
        }
    }

    private function checkCity(string $table, array $row, array &$warnings): void
    {
        $city = $row['city'] ?? null;
        if ($city && ! in_array($city, \App\Support\Cities::ALL, true)) {
            $warnings[] = "{$table}#{$row['id']}: legacy city [{$city}] is preserved as entered.";
        }
    }

    private function checkLength(string $table, array $row, string $field, int $max, array &$issues): void
    {
        if (isset($row[$field]) && is_string($row[$field]) && mb_strlen($row[$field]) > $max) {
            $issues[] = "{$table}#{$row['id']}: {$field} exceeds {$max} characters and would be truncated.";
        }
    }

    private function recordImageMapping(array &$mappings, array &$issues, string $table, array $row, string $field, string $kind): void
    {
        $from = $row[$field] ?? null;
        if ($from === null || $from === '') {
            return;
        }
        if (! is_string($from) || mb_strlen($from) > 255) {
            $issues[] = "{$table}#{$row['id']}: {$field} must be a path or URL of at most 255 characters.";
            return;
        }
        if (preg_match('#^https?://#i', $from)) {
            if (! filter_var($from, FILTER_VALIDATE_URL)) {
                $issues[] = "{$table}#{$row['id']}: {$field} is not a valid external URL.";
                return;
            }
            $mappings[] = ['table' => $table, 'legacy_id' => (string) $row['id'], 'field' => $field, 'kind' => $kind, 'from' => $from, 'to' => $from, 'external' => true];
            return;
        }
        if (str_contains(str_replace('\\', '/', $from), '../') || str_starts_with($from, 'data:')) {
            $issues[] = "{$table}#{$row['id']}: {$field} contains an unsafe image path.";
            return;
        }
        $mappings[] = ['table' => $table, 'legacy_id' => (string) $row['id'], 'field' => $field, 'kind' => $kind, 'from' => $from, 'to' => self::mapImagePath($from, $kind), 'external' => false];
    }

    // ------------------------------------------------------------------
    // Preflight / assets
    // ------------------------------------------------------------------

    /** @return array<int, string> */
    private function preflight(string $source, array $dataset, array $report, ?string $assetsRoot, bool $copyImages): array
    {
        $issues = [];

        // Target must be empty or contain only rows already recorded as
        // legacy imports. This permits repo-then-zip union imports and
        // idempotent re-runs, but refuses seeded/production-like data.
        foreach (self::ENTITY_TABLES as $entity => $table) {
            $mappedIds = DB::table('legacy_import_map')->where('entity', $entity)->whereNotNull('new_id')->pluck('new_id')->map(fn ($id) => (int) $id)->all();
            $unmapped = DB::table($table)->when($mappedIds !== [], fn ($q) => $q->whereNotIn('id', $mappedIds))->count();
            if ($unmapped > 0) {
                $issues[] = "Target table [{$table}] contains {$unmapped} unmapped row(s); import only into an empty/staging database or a database created by this importer.";
            }
            $missingTargets = DB::table('legacy_import_map')->where('entity', $entity)->whereNotNull('new_id')
                ->whereNotIn('new_id', DB::table($table)->select('id'))->count();
            if ($missingTargets > 0) {
                $issues[] = "Import map for [{$entity}] references {$missingTargets} missing target row(s).";
            }
        }
        if (DB::table('notifications')->count() > 0) {
            $issues[] = 'Target contains notifications; it is not an untouched migration staging database.';
        }

        // Existing maps for this dataset must match exactly (idempotency),
        // never silently update a previously imported row.
        foreach ($this->expectedEntities($source, $dataset) as [$entity, $legacyId, $row]) {
            $map = DB::table('legacy_import_map')->where('source', $source)->where('entity', $entity)->where('legacy_id', (string) $legacyId)->first();
            if ($map && $map->row_checksum !== self::rowChecksum($row)) {
                $issues[] = "Import conflict: {$entity} legacy id [{$legacyId}] was already imported from different source data.";
            }
        }

        // Unique-value conflicts with rows that are not the same mapped row.
        $accountRows = $source === 'repo' ? $this->rows($dataset, 'tailors') : $this->rows($dataset, 'users');
        foreach ($accountRows as $row) {
            $mappedUserId = $this->mappedId($source, 'users', $row['id']);
            foreach (['email', 'username'] as $field) {
                $value = $row[$field] ?? null;
                if (! $value) {
                    continue;
                }
                $existing = DB::table('users')->whereRaw('LOWER('.$field.') = ?', [mb_strtolower((string) $value)])->first();
                if ($existing && (int) $existing->id !== $mappedUserId) {
                    $issues[] = "Import conflict: {$field} [{$value}] already exists in the target and will not be merged.";
                }
            }
        }
        if ($source === 'repo') {
            foreach ($this->rows($dataset, 'commandes') as $row) {
                $mappedOrderId = $this->mappedId($source, 'orders', $row['id']);
                foreach (['order_code', 'tracking_code'] as $field) {
                    $existing = DB::table('orders')->where($field, $row[$field])->first();
                    if ($existing && (int) $existing->id !== $mappedOrderId) {
                        $issues[] = "Import conflict: {$field} [{$row[$field]}] already exists in the target and will not be merged.";
                    }
                }
            }
        }

        if ($assetsRoot !== null) {
            if (! is_dir($assetsRoot)) {
                $issues[] = "Assets root [{$assetsRoot}] is not a directory.";
            } else {
                foreach ($report['image_mappings'] as $mapping) {
                    if ($mapping['external'] || $mapping['kind'] === 'ai') {
                        continue;
                    }
                    $candidate = $this->findAsset($assetsRoot, $mapping);
                    if ($candidate === null) {
                        $issues[] = "Missing legacy image file for {$mapping['table']}#{$mapping['legacy_id']} [{$mapping['from']}].";
                    } elseif ($copyImages && $this->destinationConflict($mapping, $candidate)) {
                        $issues[] = "Image destination [{$mapping['to']}] already exists with different content; refusing to overwrite.";
                    }
                }
            }
        }

        return array_values(array_unique($issues));
    }

    private function findAsset(string $assetsRoot, array $mapping): ?string
    {
        $from = ltrim(str_replace('\\', '/', (string) $mapping['from']), '/');
        $candidates = array_unique([
            $from,
            preg_replace('#^back_end/#', '', $from),
            preg_replace('#^front_end/#', '', $from),
            (string) $mapping['to'],
            basename($from),
        ]);
        foreach ($candidates as $candidate) {
            $path = rtrim($assetsRoot, '/').'/'.$candidate;
            if (is_file($path)) {
                return $path;
            }
        }

        return null;
    }

    private function destinationConflict(array $mapping, string $sourcePath): bool
    {
        $to = (string) $mapping['to'];
        if ($mapping['kind'] === 'portfolio' && str_starts_with($to, 'images/')) {
            $destination = public_path($to);
            return is_file($destination) && hash_file('sha256', $destination) !== hash_file('sha256', $sourcePath);
        }
        if (Storage::disk('public')->exists($to)) {
            return hash('sha256', Storage::disk('public')->get($to)) !== hash_file('sha256', $sourcePath);
        }

        return false;
    }

    /** @return array<int, array{from: string, to: string}> */
    private function copyImages(array $mappings, string $assetsRoot): array
    {
        $copied = [];
        foreach ($mappings as $mapping) {
            if ($mapping['external'] || $mapping['kind'] === 'ai') {
                continue;
            }
            $sourcePath = $this->findAsset($assetsRoot, $mapping);
            if ($sourcePath === null) {
                continue; // preflight already reported this as an issue
            }
            $to = (string) $mapping['to'];
            if ($mapping['kind'] === 'portfolio' && str_starts_with($to, 'images/')) {
                $destination = public_path($to);
                if (! is_file($destination)) {
                    if (! is_dir(dirname($destination))) {
                        mkdir(dirname($destination), 0775, true);
                    }
                    copy($sourcePath, $destination);
                }
            } elseif (! Storage::disk('public')->exists($to)) {
                Storage::disk('public')->put($to, file_get_contents($sourcePath));
            }
            $copied[] = ['from' => (string) $mapping['from'], 'to' => $to];
        }

        return $copied;
    }

    // ------------------------------------------------------------------
    // Import implementation
    // ------------------------------------------------------------------

    private function importRepo(array $dataset, bool $preserveIds): void
    {
        foreach ($this->rows($dataset, 'tailors') as $row) {
            $userId = $this->insertMapped('repo', 'users', $row['id'], $row, [
                'name' => $row['fullname'],
                'username' => $row['username'],
                'email' => $row['email'],
                'password' => $row['password'], // verbatim hash, query builder bypasses casts
                'phone' => $row['phone'] ?? null,
                'role' => 'tailor',
                'avatar_path' => self::mapImagePath($row['avatar'] ?? null, 'avatar'),
                'locale' => 'fr',
                'theme' => 'system',
                'created_at' => $this->timestamp($row['created_at'] ?? null),
                'updated_at' => $this->timestamp($row['updated_at'] ?? $row['created_at'] ?? null),
            ], $preserveIds);

            $this->insertMapped('repo', 'tailor_profiles', $row['id'], $row, [
                'user_id' => $userId,
                'slug' => $this->uniqueSlug(($row['shop'] ?? $row['fullname']).'-'.($row['city'] ?? 'maroc')),
                'shop_name' => $row['shop'] ?? null,
                'city' => $row['city'],
                'specialty' => $row['specialty'] ?? null,
                'bio' => $row['description'] ?? null,
                'average_rating' => null,
                'reviews_count' => 0,
                'created_at' => $this->timestamp($row['created_at'] ?? null),
                'updated_at' => $this->timestamp($row['updated_at'] ?? $row['created_at'] ?? null),
            ], $preserveIds);
        }

        foreach ($this->rows($dataset, 'clients') as $row) {
            $notes = $row['notes'] ?? null;
            if (! empty($row['measurements'])) {
                $notes = trim(($notes ? $notes."\n" : '').'Legacy measurements text: '.$row['measurements']);
            }
            $this->insertMapped('repo', 'tailor_clients', $row['id'], $row, [
                'tailor_id' => $this->idMap['users'][(string) $row['tailor_id']],
                'linked_user_id' => null, // never auto-merged by email/phone
                'name' => $row['name'],
                'phone' => $row['phone'] ?? null,
                'email' => $row['email'] ?? null,
                'address' => $row['address'] ?? null,
                'gender' => self::normalizeGender($row['gender'] ?? null),
                'shoulders' => $row['shoulders'] ?? null,
                'chest' => $row['chest'] ?? null,
                'waist' => $row['waist'] ?? null,
                'hips' => $row['hips'] ?? null,
                'sleeves' => $row['sleeves'] ?? null,
                'neck' => $row['neck'] ?? null,
                'total_length' => $row['total_length'] ?? null,
                'notes' => $notes,
                'created_at' => $this->timestamp($row['created_at'] ?? null),
                'updated_at' => $this->timestamp($row['updated_at'] ?? $row['created_at'] ?? null),
            ], $preserveIds);
        }

        foreach ($this->rows($dataset, 'commandes') as $row) {
            $status = self::normalizeOrderStatus($row['status']);
            $orderId = $this->insertMapped('repo', 'orders', $row['id'], $row, [
                'tailor_id' => $this->idMap['users'][(string) $row['tailor_id']],
                'tailor_client_id' => $this->idMap['tailor_clients'][(string) $row['client_id']],
                'order_code' => $row['order_code'],
                'tracking_code' => $row['tracking_code'],
                'clothing_type' => $row['clothing_type'],
                'description' => $row['description'] ?? null,
                'measurements_snapshot' => $row['measurements'] ?? null,
                'status' => $status,
                'client_comment' => $row['comment'] ?? null,
                'price' => number_format((float) $row['price'], 2, '.', ''),
                'advance_payment' => number_format((float) $row['advance_payment'], 2, '.', ''),
                'currency' => 'MAD',
                'delivery_date' => ! empty($row['delivery_date']) ? date('Y-m-d', strtotime((string) $row['delivery_date'])) : null,
                'delivered_at' => null, // legacy has no delivered timestamp; do not invent one
                'created_at' => $this->timestamp($row['created_at'] ?? null),
                'updated_at' => $this->timestamp($row['updated_at'] ?? $row['created_at'] ?? null),
            ], $preserveIds);

            $this->insertMapped('repo', 'order_status_history', $row['id'], $row, [
                'order_id' => $orderId,
                'from_status' => null,
                'to_status' => $status,
                'changed_by_user_id' => $this->idMap['users'][(string) $row['tailor_id']],
                'note' => 'Imported legacy status; intermediate history was not available.',
                'created_at' => $this->timestamp($row['created_at'] ?? null),
            ], false);
        }

        foreach (array_values($this->rows($dataset, 'portfolio_images')) as $index => $row) {
            $this->insertMapped('repo', 'portfolio_items', $row['id'], $row, [
                'tailor_id' => $this->idMap['users'][(string) $row['tailor_id']],
                'image_path' => self::mapImagePath($row['image_path'], 'portfolio'),
                'title' => null,
                'caption' => $row['caption'] ?? null,
                'description' => null,
                'sort_order' => $index,
                'created_at' => $this->timestamp($row['created_at'] ?? null),
                'updated_at' => $this->timestamp($row['updated_at'] ?? $row['created_at'] ?? null),
            ], $preserveIds);
        }
    }

    private function importZip(array $dataset, bool $preserveIds): void
    {
        $avatarByUser = collect($this->rows($dataset, 'tailor_profiles'))
            ->mapWithKeys(fn ($row) => [(string) $row['user_id'] => self::mapImagePath($row['profile_picture'] ?? null, 'avatar')]);

        foreach ($this->rows($dataset, 'users') as $row) {
            $this->insertMapped('zip', 'users', $row['id'], $row, [
                'name' => $row['name'],
                'username' => null,
                'email' => $row['email'],
                'password' => $row['password'], // verbatim hash
                'phone' => $row['phone'] ?? null,
                'role' => $row['role'],
                'avatar_path' => $avatarByUser->get((string) $row['id']),
                'locale' => 'fr',
                'theme' => 'system',
                'created_at' => $this->timestamp($row['created_at'] ?? null),
                'updated_at' => $this->timestamp($row['updated_at'] ?? $row['created_at'] ?? null),
            ], $preserveIds);
        }

        $userNames = collect($this->rows($dataset, 'users'))->mapWithKeys(fn ($r) => [(string) $r['id'] => $r['name']]);
        foreach ($this->rows($dataset, 'tailor_profiles') as $row) {
            $this->insertMapped('zip', 'tailor_profiles', $row['id'], $row, [
                'user_id' => $this->idMap['users'][(string) $row['user_id']],
                'slug' => $this->uniqueSlug(($userNames->get((string) $row['user_id']) ?? 'atelier').'-'.($row['city'] ?? 'maroc')),
                'shop_name' => null,
                'city' => $row['city'],
                'specialty' => $row['specialty'] ?? null,
                'bio' => $row['bio'] ?? null,
                'average_rating' => null,
                'reviews_count' => 0,
                'created_at' => $this->timestamp($row['created_at'] ?? null),
                'updated_at' => $this->timestamp($row['updated_at'] ?? $row['created_at'] ?? null),
            ], $preserveIds);
        }

        foreach ($this->rows($dataset, 'client_profiles') as $row) {
            $this->insertMapped('zip', 'client_profiles', $row['id'], $row, [
                'user_id' => $this->idMap['users'][(string) $row['user_id']],
                'address' => $row['address'] ?? null,
                'gender' => self::normalizeGender($row['gender'] ?? null),
                'created_at' => $this->timestamp($row['created_at'] ?? null),
                'updated_at' => $this->timestamp($row['updated_at'] ?? $row['created_at'] ?? null),
            ], $preserveIds);
        }

        foreach ($this->rows($dataset, 'measurements') as $row) {
            $values = ['client_id' => $this->idMap['users'][(string) $row['client_id']], 'notes' => $row['notes'] ?? null];
            foreach (['chest', 'waist', 'hips', 'shoulders', 'sleeve', 'neck', 'length'] as $field) {
                $values[$field] = isset($row[$field]) && $row[$field] !== '' && $row[$field] !== null
                    ? number_format((float) $row[$field], 2, '.', '') : null;
            }
            $values['created_at'] = $this->timestamp($row['created_at'] ?? null);
            $values['updated_at'] = $this->timestamp($row['updated_at'] ?? $row['created_at'] ?? null);
            $this->insertMapped('zip', 'measurements', $row['id'], $row, $values, $preserveIds);
        }

        foreach ($this->rows($dataset, 'requests') as $row) {
            $this->insertMapped('zip', 'tailoring_requests', $row['id'], $row, [
                'client_id' => $this->idMap['users'][(string) $row['client_id']],
                'tailor_id' => $this->idMap['users'][(string) $row['tailor_id']],
                'description' => $row['description'],
                'status' => self::normalizeRequestStatus($row['status']),
                'ai_image_path' => self::mapImagePath($row['ai_image_path'] ?? null, 'ai'),
                'responded_at' => null, // legacy has no response timestamp
                'created_at' => $this->timestamp($row['created_at'] ?? null),
                'updated_at' => $this->timestamp($row['updated_at'] ?? $row['created_at'] ?? null),
            ], $preserveIds);
        }

        foreach ($this->rows($dataset, 'ratings_reviews') as $row) {
            $this->insertMapped('zip', 'reviews', $row['id'], $row, [
                'client_id' => $this->idMap['users'][(string) $row['client_id']],
                'tailor_id' => $this->idMap['users'][(string) $row['tailor_id']],
                'stars' => (int) $row['stars'],
                'comment' => $row['comment'] ?? null,
                'created_at' => $this->timestamp($row['created_at'] ?? null),
                'updated_at' => $this->timestamp($row['updated_at'] ?? $row['created_at'] ?? null),
            ], $preserveIds);
        }

        foreach (array_values($this->rows($dataset, 'gallery_portfolio')) as $index => $row) {
            $this->insertMapped('zip', 'portfolio_items', $row['id'], $row, [
                'tailor_id' => $this->idMap['users'][(string) $row['tailor_id']],
                'image_path' => self::mapImagePath($row['image_path'], 'portfolio'),
                'title' => $row['title'] ?? null,
                'caption' => null,
                'description' => $row['description'] ?? null,
                'sort_order' => $index,
                'created_at' => $this->timestamp($row['created_at'] ?? null),
                'updated_at' => $this->timestamp($row['updated_at'] ?? $row['created_at'] ?? null),
            ], $preserveIds);
        }
    }

    private function insertMapped(string $source, string $entity, mixed $legacyId, array $sourceRow, array $values, bool $preserveId): int
    {
        $legacyId = (string) $legacyId;
        if (isset($this->idMap[$entity][$legacyId])) {
            $this->skipped[$entity] = ($this->skipped[$entity] ?? 0) + 1;
            return $this->idMap[$entity][$legacyId];
        }

        $table = self::ENTITY_TABLES[$entity];
        if ($preserveId && $this->isPositiveId($legacyId) && ! DB::table($table)->where('id', (int) $legacyId)->exists()) {
            $values = array_merge(['id' => (int) $legacyId], $values);
        }
        $newId = (int) DB::table($table)->insertGetId($values);

        DB::table('legacy_import_map')->insert([
            'source' => $source,
            'entity' => $entity,
            'legacy_id' => $legacyId,
            'new_id' => $newId,
            'row_checksum' => self::rowChecksum($sourceRow),
            'imported_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->idMap[$entity][$legacyId] = $newId;
        $this->imported[$entity] = ($this->imported[$entity] ?? 0) + 1;

        return $newId;
    }

    private function loadExistingMaps(string $source, array $dataset): void
    {
        foreach ($this->expectedEntities($source, $dataset) as [$entity, $legacyId]) {
            $newId = $this->mappedId($source, $entity, $legacyId);
            if ($newId !== null) {
                $this->idMap[$entity][(string) $legacyId] = $newId;
            }
        }
    }

    /** @return array<int, array{0: string, 1: mixed, 2: array}> */
    public function expectedEntities(string $source, array $dataset): array
    {
        $entities = [];
        if ($source === 'repo') {
            foreach ($this->rows($dataset, 'tailors') as $row) {
                $entities[] = ['users', $row['id'], $row];
                $entities[] = ['tailor_profiles', $row['id'], $row];
            }
            foreach ($this->rows($dataset, 'clients') as $row) {
                $entities[] = ['tailor_clients', $row['id'], $row];
            }
            foreach ($this->rows($dataset, 'commandes') as $row) {
                $entities[] = ['orders', $row['id'], $row];
                $entities[] = ['order_status_history', $row['id'], $row];
            }
            foreach ($this->rows($dataset, 'portfolio_images') as $row) {
                $entities[] = ['portfolio_items', $row['id'], $row];
            }
        } else {
            $map = [
                'users' => 'users',
                'tailor_profiles' => 'tailor_profiles',
                'client_profiles' => 'client_profiles',
                'measurements' => 'measurements',
                'requests' => 'tailoring_requests',
                'ratings_reviews' => 'reviews',
                'gallery_portfolio' => 'portfolio_items',
            ];
            foreach ($map as $legacyTable => $entity) {
                foreach ($this->rows($dataset, $legacyTable) as $row) {
                    $entities[] = [$entity, $row['id'], $row];
                }
            }
        }

        return $entities;
    }

    private function mappedId(string $source, string $entity, mixed $legacyId): ?int
    {
        $newId = DB::table('legacy_import_map')->where('source', $source)->where('entity', $entity)
            ->where('legacy_id', (string) $legacyId)->value('new_id');

        return $newId === null ? null : (int) $newId;
    }

    private function advanceCodeSequence(): void
    {
        $max = 0;
        foreach (DB::table('orders')->get(['order_code', 'tracking_code']) as $order) {
            foreach ([$order->order_code, $order->tracking_code] as $code) {
                if (preg_match('/^(?:KHY|TRK)-(\d+)/', (string) $code, $matches)) {
                    $max = max($max, (int) $matches[1]);
                }
            }
        }
        if ($max === 0) {
            return;
        }
        $existing = DB::table('code_sequences')->where('sequence_key', 'order_code')->first();
        if (! $existing) {
            DB::table('code_sequences')->insert([
                'sequence_key' => 'order_code', 'next_value' => $max + 1,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        } elseif ((int) $existing->next_value <= $max) {
            DB::table('code_sequences')->where('id', $existing->id)
                ->update(['next_value' => $max + 1, 'updated_at' => now()]);
        }
    }

    private function recomputeRatingCaches(): void
    {
        foreach (DB::table('tailor_profiles')->get(['id', 'user_id']) as $profile) {
            $aggregate = DB::table('reviews')->where('tailor_id', $profile->user_id)
                ->selectRaw('COUNT(*) as total, AVG(stars) as average')->first();
            DB::table('tailor_profiles')->where('id', $profile->id)->update([
                'reviews_count' => (int) $aggregate->total,
                'average_rating' => $aggregate->total > 0 ? number_format((float) $aggregate->average, 2, '.', '') : null,
                'updated_at' => now(),
            ]);
        }
    }

    private function uniqueSlug(string $base): string
    {
        $slug = Str::slug($base) ?: 'atelier';
        $slug = Str::limit($slug, 130, '');
        $candidate = $slug;
        $suffix = 2;
        while (DB::table('tailor_profiles')->where('slug', $candidate)->exists()) {
            $candidate = $slug.'-'.$suffix++;
        }

        return $candidate;
    }

    private function timestamp(mixed $value): string
    {
        return $value ? date('Y-m-d H:i:s', strtotime((string) $value)) : now()->toDateTimeString();
    }

    /** @return array<int, array<string, mixed>> */
    private function rows(array $dataset, string $table): array
    {
        $rows = $dataset[$table] ?? [];

        return is_array($rows) ? array_values(array_filter($rows, 'is_array')) : [];
    }

    /** @return array<int, string> */
    private function ids(array $rows): array
    {
        return array_values(array_filter(array_map(fn ($r) => isset($r['id']) ? (string) $r['id'] : null, $rows)));
    }

    private function isPositiveId(mixed $id): bool
    {
        return is_numeric($id) && (float) $id === (float) (int) $id && (int) $id > 0;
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
