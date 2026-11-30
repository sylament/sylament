<?php

declare(strict_types=1);

namespace Sylament\Website;

use RuntimeException;

final class CompileError extends RuntimeException
{
    public function __construct(string $path, int $line, string $message)
    {
        parent::__construct("{$path}:{$line}: {$message}");
    }
}
