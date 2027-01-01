<?php
namespace App\Support;
use Illuminate\Database\Eloquent\Builder;
/**
 * Escapes LIKE wildcards so user search text matches literally.
 * The explicit ESCAPE clause is required on SQLite (no default escape
 * character) and matches MySQL/MariaDB's backslash default.
 */
class LikePattern
{
    public static function contains(string $term): string
    {
        return '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term).'%';
    }

    public static function whereContains(Builder $query, string $column, string $term, string $boolean = 'and'): Builder
    {
        return $query->whereRaw("{$column} like ? escape ?", [self::contains($term), '\\'], $boolean);
    }
}
