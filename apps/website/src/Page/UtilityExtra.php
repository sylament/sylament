<?php

declare(strict_types=1);

namespace Sylament\Website\Page;

/**
 * The names one method's closure takes beyond its context's set.
 */
final readonly class UtilityExtra
{
    /**
     * @param class-string      $class the class a page names the method on, which has it declared or inherited (`Field` for a field's)
     * @param list<UtilityName> $names
     */
    public function __construct(
        public string $class,
        public array $names,
    ) {}
}
