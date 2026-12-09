<?php

declare(strict_types=1);

namespace Sylament\Website\Page;

/**
 * The names one method's closure takes beyond its context's set.
 */
final readonly class UtilityExtra
{
    /**
     * @param class-string      $class the class that declares the method
     * @param list<UtilityName> $names
     */
    public function __construct(
        public string $class,
        public array $names,
    ) {}
}
