<?php

declare(strict_types=1);

namespace Sylament\Panels\Commands;

use Composer\InstalledVersions;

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
}
