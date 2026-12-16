<?php

declare(strict_types=1);

namespace Sylament\Support\Commands;

use Composer\InstalledVersions;
use JsonException;
use ReflectionClass;
use RuntimeException;
use Sylament\Support\Checks\InstalledPackage;

/**
 * @internal
 */
class InstalledPackageReader
{
    /**
     * @return list<string>
     */
    public function getInstalledPackages(): array
    {
        return InstalledVersions::getInstalledPackages();
    }

    public function getInstallPath(string $packageName): ?string
    {
        return InstalledVersions::isInstalled($packageName) ? InstalledVersions::getInstallPath($packageName) : null;
    }

    /**
     * Every installed package with what `InstalledVersions` does not carry (type, requirements, keywords, autoload),
     * read from the `installed.json` beside the `InstalledVersions` class itself.
     *
     * @return array<string, InstalledPackage>
     *
     * @throws RuntimeException when the file is missing or holds no list of packages
     */
    public function getPackages(): array
    {
        $composerDirectory = dirname((string) new ReflectionClass(InstalledVersions::class)->getFileName());
        $path = "{$composerDirectory}/installed.json";
        $contents = is_file($path) ? file_get_contents($path) : false;

        if ($contents === false) {
            throw new RuntimeException(sprintf('Could not read %s.', $path));
        }

        try {
            $installed = json_decode($contents, associative: true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException $jsonException) {
            throw new RuntimeException(sprintf('%s is no valid JSON (%s).', $path, $jsonException->getMessage()), previous: $jsonException);
        }

        if ((! is_array($installed)) || (! is_array($installed['packages'] ?? null))) {
            throw new RuntimeException(sprintf('%s lists no packages.', $path));
        }

        $list = $installed['packages'];
        $devNames = $this->readStrings($installed['dev-package-names'] ?? []);
        $packages = [];

        foreach ($list as $package) {
            if ((! is_array($package)) || (! is_string($package['name'] ?? null)) || (! is_string($package['install-path'] ?? null))) {
                continue;
            }

            $installPath = realpath("{$composerDirectory}/{$package['install-path']}");

            if ($installPath === false) {
                continue;
            }

            $psr4 = [];
            $autoload = $package['autoload'] ?? [];

            foreach ((is_array($autoload) && is_array($autoload['psr-4'] ?? null)) ? $autoload['psr-4'] : [] as $namespace => $directories) {
                if (is_string($namespace)) {
                    $psr4[$namespace] = is_string($directories) ? [$directories] : $this->readStrings($directories);
                }
            }

            $requires = $package['require'] ?? [];

            $packages[$package['name']] = new InstalledPackage(
                name: $package['name'],
                type: is_string($package['type'] ?? null) ? $package['type'] : 'library',
                installPath: $installPath,
                requires: is_array($requires) ? array_values(array_filter(array_keys($requires), is_string(...))) : [],
                keywords: $this->readStrings($package['keywords'] ?? []),
                psr4: $psr4,
                isDev: in_array($package['name'], $devNames, true),
            );
        }

        return $packages;
    }

    /**
     * @return list<string>
     */
    private function readStrings(mixed $values): array
    {
        return is_array($values) ? array_values(array_filter($values, is_string(...))) : [];
    }
}
