<?php

declare(strict_types=1);

namespace Sylament\Panels\Checks;

use LogicException;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelRegistry;
use Sylament\Support\Checks\CheckContext;
use Sylament\Support\Commands\InstalledPackageReader;
use Symfony\Component\AssetMapper\AssetMapperRepository;
use Symfony\Component\AssetMapper\ImportMap\ImportMapConfigReader;
use Symfony\Component\Routing\RouteCollection;
use Symfony\Component\Routing\RouterInterface;

/**
 * The sources one run of the checks reads, the panels among them.
 *
 * @internal
 */
final class PanelCheckContext extends CheckContext
{
    /**
     * @var array<string, Panel>|null
     */
    private ?array $panels = null;

    /**
     * @param array<string, string> $bundles the `kernel.bundles` parameter: each bundle's name => its class
     */
    public function __construct(
        string $projectDirectory,
        array $bundles,
        string $environment,
        bool $isDebug,
        ImportMapConfigReader $importMapConfigReader,
        AssetMapperRepository $assetMapperRepository,
        RouterInterface $router,
        InstalledPackageReader $installedPackageReader,
        private readonly PanelRegistry $panelRegistry,
    ) {
        parent::__construct($projectDirectory, $bundles, $environment, $isDebug, $importMapConfigReader, $assetMapperRepository, $router, $installedPackageReader);
    }

    /**
     * @throws LogicException when the context is not one the panels' runner built
     */
    public static function of(CheckContext $context): self
    {
        if (! $context instanceof self) {
            throw new LogicException(sprintf("A check that reads the panels needs a %s, which only the panels' check runner builds.", self::class));
        }

        return $context;
    }

    /**
     * @return array<string, Panel>
     */
    public function getPanels(): array
    {
        return $this->panels ??= $this->read('panels', 'The panels could not be built', $this->panelRegistry->all(...));
    }

    public function getRoutes(): RouteCollection
    {
        // The panels' route loader builds the panels, so a provider that throws is reported once, as the panels' failure.
        $this->getPanels();

        return parent::getRoutes();
    }
}
