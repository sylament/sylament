<?php

declare(strict_types=1);

namespace Sylament\Website\Page;

/**
 * A labeled group of the navigation list: a package's pages, or inside such a group a subgroup of one
 * kind's pages, which holds pages only.
 */
final readonly class NavigationGroup
{
    /**
     * @param list<Page|NavigationGroup> $pages
     */
    public function __construct(
        public string $label,
        public array $pages,
    ) {}
}
