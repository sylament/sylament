<?php

declare(strict_types=1);

namespace Sylament\Panels\DependencyInjection;

use Sylament\Panels\Pages\Page;
use Sylament\Panels\Resources\Resource;

/**
 * The resource and page classes a panel may discover, listed by the panels' compiler passes, so a panel
 * finds them by comparing strings and never scans a directory.
 *
 * @internal
 */
final readonly class DiscoverableComponents
{
    /**
     * @param list<class-string<Resource>> $resources
     * @param list<class-string<Page>> $pages
     */
    public function __construct(
        private array $resources,
        private array $pages,
    ) {
    }

    /**
     * @return list<class-string<Resource>>
     */
    public function getResources(string $namespace): array
    {
        return $this->filter($this->resources, $namespace);
    }

    /**
     * @return list<class-string<Page>>
     */
    public function getPages(string $namespace): array
    {
        return $this->filter($this->pages, $namespace);
    }

    /**
     * @template T of object
     *
     * @param list<class-string<T>> $classes
     *
     * @return list<class-string<T>>
     */
    private function filter(array $classes, string $namespace): array
    {
        $prefix = mb_strtolower($namespace . '\\');

        return array_values(array_filter(
            $classes,
            fn (string $class): bool => str_starts_with(mb_strtolower($class), $prefix),
        ));
    }
}
