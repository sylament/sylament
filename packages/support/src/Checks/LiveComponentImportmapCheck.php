<?php

declare(strict_types=1);

namespace Sylament\Support\Checks;

/**
 * Every `path:` entry `symfony/ux-live-component` declares is in `importmap.php` and resolves, because `@sylament/support` imports it.
 *
 * @internal
 */
class LiveComponentImportmapCheck implements Check
{
    private const string PACKAGE = 'symfony/ux-live-component';

    public function getSubject(): string
    {
        return '@symfony/ux-live-component';
    }

    public function check(CheckContext $context): iterable
    {
        $package = $context->getPackages()[self::PACKAGE] ?? null;

        if (! $package instanceof InstalledPackage) {
            return;
        }

        $fix = sprintf('Run bin/console sylament:install, or, with Flex, composer update %s; neither rewrites an entry importmap.php holds, so remove a stale one first.', self::PACKAGE);
        $consequence = 'so @sylament/support fails to load, and with it every module graph that imports it: no Stimulus controller starts';

        foreach ($context->getSymfonySection($package)['importmap'] ?? [] as $name => $declaration) {
            if ((! is_string($name)) || (! is_string($declaration)) || (! str_starts_with($declaration, 'path:'))) {
                continue;
            }

            $entries = $context->getImportMapEntries();

            if (! $entries->has($name)) {
                yield new Finding(Severity::Error, sprintf('importmap.php has no %s entry, which %s declares, %s.', $name, self::PACKAGE, $consequence), $fix);

                continue;
            }

            $entry = $entries->get($name);

            if ($entry->isRemotePackage()) {
                yield new Finding(Severity::Error, sprintf('importmap.php maps %s to a remote package, but %s declares it as a path into the package, %s.', $name, self::PACKAGE, $consequence), $fix);
            } elseif (! $context->resolvesToAsset($entry)) {
                yield new Finding(Severity::Error, sprintf('importmap.php maps %s to %s, which no asset path holds, %s.', $name, $entry->path, $consequence), $fix);
            }
        }
    }
}
