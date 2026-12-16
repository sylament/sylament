<?php

declare(strict_types=1);

namespace Sylament\Support\Checks;

use Throwable;

/**
 * @internal
 */
final readonly class Finding
{
    public function __construct(
        public Severity $severity,
        public string $message,
        public string $fix,
        public ?Throwable $cause = null,
    ) {}

    /**
     * @param iterable<self> $findings
     */
    public static function hasError(iterable $findings): bool
    {
        foreach ($findings as $finding) {
            if ($finding->severity === Severity::Error) {
                return true;
            }
        }

        return false;
    }
}
