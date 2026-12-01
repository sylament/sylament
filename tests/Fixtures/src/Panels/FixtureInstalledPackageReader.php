<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels;

use LogicException;
use Sylament\Panels\Checks\InstalledPackage;
use Sylament\Panels\Commands\InstalledPackageReader;

/**
 * The installed packages of a test's own project, in place of the application's `vendor/`: each sits at `vendor/<name>`
 * under the project, where the test writes its `assets/package.json`.
 */
class FixtureInstalledPackageReader extends InstalledPackageReader
{
    /**
     * @param array<string, InstalledPackage> $packages
     */
    public function __construct(
        private readonly array $packages,
    ) {
    }

    /**
     * @param list<string>|array<string, array{type?: string, requires?: list<string>, keywords?: list<string>, psr4?: array<string, list<string>>, isDev?: bool}> $packages a list of names, or each name with what differs from a plain package of the `symfony-ux` keyword
     */
    public static function of(string $projectDirectory, array $packages): self
    {
        $installed = [];

        foreach ($packages as $key => $value) {
            [$name, $declaration] = is_string($value) ? [$value, []] : [is_string($key) ? $key : throw new LogicException('A package declaration is keyed by its name.'), $value];

            $installed[$name] = new InstalledPackage(
                name: $name,
                type: $declaration['type'] ?? 'library',
                installPath: "{$projectDirectory}/vendor/{$name}",
                requires: $declaration['requires'] ?? [],
                keywords: $declaration['keywords'] ?? ['symfony-ux'],
                psr4: $declaration['psr4'] ?? [],
                isDev: $declaration['isDev'] ?? false,
            );
        }

        return new self($installed);
    }

    public function getInstalledPackages(): array
    {
        return array_keys($this->packages);
    }

    public function getInstallPath(string $packageName): ?string
    {
        return ($this->packages[$packageName] ?? null)?->installPath;
    }

    public function getPackages(): array
    {
        return $this->packages;
    }
}
