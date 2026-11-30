<?php

declare(strict_types=1);

namespace Sylament\Website\Page;

/**
 * One of our own tags in a page, `<Example name="…" />`, at its 1-based line in the source file.
 */
final readonly class Tag
{
    /**
     * @param array<string, string|true> $attributes a bare attribute is `true`
     */
    public function __construct(
        public string $name,
        public array $attributes,
        public int $line,
    ) {
    }
}
