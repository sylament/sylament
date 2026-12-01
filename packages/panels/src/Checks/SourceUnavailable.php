<?php

declare(strict_types=1);

namespace Sylament\Panels\Checks;

use RuntimeException;
use Throwable;

/**
 * A source a check reads could not be read; the first check to hit it reports the cause, every later one is skipped.
 *
 * @internal
 */
final class SourceUnavailable extends RuntimeException
{
    public function __construct(
        public readonly string $source,
        public readonly string $subject,
        public readonly bool $isFirst,
        ?Throwable $previous = null,
    ) {
        parent::__construct($subject . (($previous instanceof Throwable) ? ': ' . $previous->getMessage() : ''), previous: $previous);
    }
}
