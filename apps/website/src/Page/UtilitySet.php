<?php

declare(strict_types=1);

namespace Sylament\Website\Page;

/**
 * The names a `<UtilityInjection>` tag shows: a context's set, with the names of the method it adds.
 */
final readonly class UtilitySet
{
    /**
     * @param list<UtilityName> $names
     * @param string|null       $method the method whose extras lead the names, or null for the set alone
     */
    public function __construct(
        public string $title,
        public array $names,
        public ?string $method = null,
    ) {}
}
