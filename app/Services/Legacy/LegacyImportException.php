<?php

namespace App\Services\Legacy;

use RuntimeException;

/**
 * Raised when a legacy import is refused or rolled back. The report is
 * deliberately safe to print: it contains counts, legacy IDs, field names,
 * and image paths, but never password hashes or other row contents.
 */
class LegacyImportException extends RuntimeException
{
    /** @param array<string, mixed> $report */
    public function __construct(string $message, public readonly array $report = [])
    {
        parent::__construct($message);
    }
}
