<?php
namespace App\Support;
use Illuminate\Support\Facades\Storage;
/**
 * Deletes only files this application itself stored on the public disk.
 * Legacy-imported or hand-edited paths (external URLs, bundled brand/demo
 * assets, traversal attempts) are never unlinked.
 */
class PublicUploads
{
    /** @var list<string> */
    private const OWNED_PREFIXES = ['avatars/', 'portfolio/'];

    public static function deleteIfOwned(?string $path): void
    {
        if (! $path || str_contains($path, '..') || str_contains($path, '\\')) {
            return;
        }
        foreach (self::OWNED_PREFIXES as $prefix) {
            if (str_starts_with($path, $prefix)) {
                Storage::disk('public')->delete($path);
                return;
            }
        }
    }
}
