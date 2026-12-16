<?php

declare(strict_types=1);

namespace Sylament\Support\Checks;

/**
 * Every `path:` entry a `sylament/*` package declares, `@sylament/support` among them, is in `importmap.php` and resolves.
 *
 * @internal
 */
class PackageImportCheck implements Check
{
    public function getSubject(): string
    {
        return '@sylament/support';
    }

    public function check(CheckContext $context): iterable
    {
        $entries = null;

        foreach ($context->getPackages() as $package) {
            if (! $package->isSylament()) {
                continue;
            }

            foreach ($context->getSymfonySection($package)['importmap'] ?? [] as $name => $declaration) {
                if ((! is_string($name)) || (! is_string($declaration)) || (! str_starts_with($declaration, 'path:'))) {
                    continue;
                }

                $entries ??= $context->getImportMapEntries();
                $fix = 'Run bin/console sylament:install, or, with Flex, composer update "sylament/*"; neither rewrites an entry importmap.php holds, so remove a stale one first.';

                if (! $entries->has($name)) {
                    yield new Finding(Severity::Error, sprintf('importmap.php has no %s entry, which %s declares, so every controller that imports it fails to load.', $name, $package->name), $fix);

                    continue;
                }

                $entry = $entries->get($name);

                if ($entry->isRemotePackage()) {
                    yield new Finding(Severity::Error, sprintf('importmap.php maps %s to a remote package, but %s declares it as a path into the package.', $name, $package->name), $fix);
                } elseif (! $context->resolvesToAsset($entry)) {
                    yield new Finding(Severity::Error, sprintf('importmap.php maps %s to %s, which no asset path holds, so every controller that imports it fails to load.', $name, $entry->path), $fix);
                }
            }
        }
    }
}
