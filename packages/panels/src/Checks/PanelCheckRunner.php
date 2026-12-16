<?php

declare(strict_types=1);

namespace Sylament\Panels\Checks;

use Sylament\Panels\PanelRegistry;
use Sylament\Support\Checks\Check;
use Sylament\Support\Checks\CheckRunner;
use Sylament\Support\Commands\InstalledPackageReader;
use Symfony\Component\AssetMapper\AssetMapperRepository;
use Symfony\Component\AssetMapper\ImportMap\ImportMapConfigReader;
use Symfony\Component\Routing\RouterInterface;

/**
 * Runs the checks against a context that reads the panels too; the panels bundle decorates support's runner with it.
 *
 * @internal
 */
readonly class PanelCheckRunner extends CheckRunner
{
    /**
     * @param iterable<Check>       $checks
     * @param array<string, string> $bundles the `kernel.bundles` parameter
     */
    public function __construct(
        iterable $checks,
        string $projectDirectory,
        array $bundles,
        string $environment,
        bool $isDebug,
        ImportMapConfigReader $importMapConfigReader,
        AssetMapperRepository $assetMapperRepository,
        RouterInterface $router,
        InstalledPackageReader $installedPackageReader,
        protected PanelRegistry $panelRegistry,
    ) {
        parent::__construct($checks, $projectDirectory, $bundles, $environment, $isDebug, $importMapConfigReader, $assetMapperRepository, $router, $installedPackageReader);
    }

    protected function createContext(): PanelCheckContext
    {
        return new PanelCheckContext($this->projectDirectory, $this->bundles, $this->environment, $this->isDebug, $this->importMapConfigReader, $this->assetMapperRepository, $this->router, $this->installedPackageReader, $this->panelRegistry);
    }
}
