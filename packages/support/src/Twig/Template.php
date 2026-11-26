<?php

declare(strict_types=1);

namespace Sylament\Support\Twig;

final readonly class Template
{
    /**
     * @param array<string, mixed> $context
     */
    public function __construct(
        public string $name,
        public array $context = [],
    ) {
    }
}
