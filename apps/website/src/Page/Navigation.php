<?php

declare(strict_types=1);

namespace Sylament\Website\Page;

/**
 * The docs in the order `docs/public/navigation.yaml` lists them.
 */
final readonly class Navigation
{
    /**
     * @param list<Page|NavigationGroup> $entries
     */
    public function __construct(
        public array $entries,
    ) {}
}
