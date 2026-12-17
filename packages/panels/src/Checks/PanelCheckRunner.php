<?php

declare(strict_types=1);

namespace Sylament\Panels\Checks;

use Sylament\Panels\PanelRegistry;
use Sylament\Support\Checks\Check;
use Sylament\Support\Checks\CheckRunner;
use Sylament\Support\Commands\InstalledPackageReader;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\AssetMapper\AssetMapperRepository;
use Symfony\Component\AssetMapper\ImportMap\ImportMapConfigReader;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Security\Http\AccessMapInterface;

/**
 * Runs the checks against a context that reads the panels too; the panels bundle decorates support's runner with it.
 *
 * @internal
 */
readonly class PanelCheckRunner extends CheckRunner
{
    /**
     * @param iterable<Check>       $checks
     * @param array<string, string> $bundles   the `kernel.bundles` parameter
     * @param Security|null         $security  the firewalls and the `access_control` rules, which only a kernel with SecurityBundle wires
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
        protected ?Security $security = null,
        protected ?AccessMapInterface $accessMap = null,
    ) {
        parent::__construct($checks, $projectDirectory, $bundles, $environment, $isDebug, $importMapConfigReader, $assetMapperRepository, $router, $installedPackageReader);
    }

    protected function createContext(): PanelCheckContext
    {
        return new PanelCheckContext($this->projectDirectory, $this->bundles, $this->environment, $this->isDebug, $this->importMapConfigReader, $this->assetMapperRepository, $this->router, $this->installedPackageReader, $this->panelRegistry, $this->security, $this->accessMap);
    }
}
