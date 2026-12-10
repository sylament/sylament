<?php

declare(strict_types=1);

namespace Sylament\Website\Output;

use Sylament\Website\Page\Navigation;
use Sylament\Website\Page\NavigationGroup;
use Sylament\Website\Page\Page;
use Symfony\Component\Filesystem\Filesystem;

/**
 * Writes `sidebar.json`, the sidebar Starlight shows, in the order of the navigation list.
 */
final readonly class SidebarWriter
{
    public function __construct(
        private Filesystem $filesystem = new Filesystem(),
    ) {}

    public function write(Navigation $navigation, string $out): void
    {
        $items = array_map(
            fn(Page|NavigationGroup $entry): array => $entry instanceof NavigationGroup ? $this->group($entry) : $this->item($entry),
            $navigation->entries,
        );

        $this->filesystem->dumpFile("{$out}/sidebar.json", json_encode($items, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . "\n");
    }

    /**
     * @return array{label: string, collapsed: true, items: list<array<string, mixed>>}
     */
    private function group(NavigationGroup $group): array
    {
        return [
            'label' => $group->label,
            'collapsed' => true,
            'items' => array_map(
                fn(Page|NavigationGroup $entry): array => $entry instanceof NavigationGroup ? $this->group($entry) : $this->groupItem($entry),
                $group->pages,
            ),
        ];
    }

    /**
     * @return array{slug: string, label?: string}
     */
    private function groupItem(Page $page): array
    {
        return preg_match('#^[^/]+/index$#', $page->path) === 1 ? [...$this->item($page), 'label' => 'Overview'] : $this->item($page);
    }

    /**
     * @return array{slug: string}
     */
    private function item(Page $page): array
    {
        $path = $page->path === 'index' ? '' : (string) preg_replace('#/index$#', '', $page->path);

        return ['slug' => $path === '' ? 'docs' : "docs/{$path}"];
    }
}
