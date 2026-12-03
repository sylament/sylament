<?php

declare(strict_types=1);

namespace Sylament\Website\Page;

final readonly class NavigationGroup
{
    /**
     * @param list<Page> $pages
     */
    public function __construct(
        public string $label,
        public array $pages,
    ) {}
}
