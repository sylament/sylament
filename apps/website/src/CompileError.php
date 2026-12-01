<?php

declare(strict_types=1);

namespace Sylament\Website;

use RuntimeException;
use Throwable;

final class CompileError extends RuntimeException
{
    public function __construct(string $path, int $line, string $message, ?Throwable $previous = null)
    {
        parent::__construct("{$path}:{$line}: {$message}", previous: $previous);
    }
}
