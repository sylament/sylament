<?php

declare(strict_types=1);

namespace Sylament\Website\Page;

/**
 * One name a closure can take, from `utility-injection.yaml`.
 */
final readonly class UtilityName
{
    /**
     * @param string $name its parameter name, without the `$`
     * @param string $type its PHP type as a signature writes it
     */
    public function __construct(
        public string $name,
        public string $type,
        public string $description,
    ) {}
}
