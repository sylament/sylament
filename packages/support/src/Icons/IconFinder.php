<?php

declare(strict_types=1);

namespace Sylament\Support\Icons;

use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;
use Symfony\UX\Icons\IconFinderInterface;

/**
 * @internal the icons Sylament's PHP names, which ux-icons' template finder never reads, so `ux:icons:lock` and the cache warmer see them
 */
class IconFinder implements IconFinderInterface
{
    /**
     * @param array<string, string> $configuredIcons the `sylament.icons` map
     * @param array<string, array{path: string, namespace: string}> $bundlesMetadata
     */
    public function __construct(
        private readonly array $configuredIcons,
        private readonly array $bundlesMetadata,
    ) {
    }

    public function icons(): iterable
    {
        yield from array_values($this->configuredIcons);

        foreach ($this->bundlesMetadata as $bundle) {
            if (!str_starts_with($bundle['namespace'], 'Sylament\\') || !is_dir($bundle['path'] . '/src')) {
                continue;
            }

            /** @var SplFileInfo $file */
            foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($bundle['path'] . '/src', RecursiveDirectoryIterator::SKIP_DOTS)) as $file) {
                if ($file->getExtension() !== 'php') {
                    continue;
                }

                preg_match_all("/'(heroicons:[a-z0-9-]+)'/", (string) file_get_contents($file->getPathname()), $matches);

                yield from $matches[1];
            }
        }
    }
}
