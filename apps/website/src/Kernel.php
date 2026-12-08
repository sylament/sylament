<?php

declare(strict_types=1);

namespace Sylament\Website;

use Doctrine\Bundle\DoctrineBundle\DoctrineBundle;
use Sylament\Actions\SylamentActionsBundle;
use Sylament\Forms\SylamentFormsBundle;
use Sylament\Infolists\SylamentInfolistsBundle;
use Sylament\Notifications\SylamentNotificationsBundle;
use Sylament\Panels\SylamentPanelsBundle;
use Sylament\Schemas\SylamentSchemasBundle;
use Sylament\Support\SylamentSupportBundle;
use Sylament\Tables\SylamentTablesBundle;
use Sylament\Website\Http\HealthController;
use Sylament\Widgets\SylamentWidgetsBundle;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Bundle\TwigBundle\TwigBundle;
use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\Config\Resource\DirectoryResource;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\Kernel as BaseKernel;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;
use Symfony\Component\Routing\RouteCollection;
use Symfony\UX\Icons\UXIconsBundle;
use Symfony\UX\LiveComponent\LiveComponentBundle;
use Symfony\UX\StimulusBundle\StimulusBundle;
use Symfony\UX\TwigComponent\TwigComponentBundle;

/**
 * A default install of Sylament's bundles. In the `docs` environment it renders the docs
 * examples at compile time; in `prod` it serves their live requests, statelessly.
 */
class Kernel extends BaseKernel
{
    use MicroKernelTrait {
        getKernelParameters as private getMicroKernelParameters;
        loadRoutes as private loadConfiguredRoutes;
    }

    /**
     * @param string $sourceRoot the resolved docs source directory, `docs/public` by default
     */
    public function __construct(
        private readonly string $sourceRoot,
        string $environment = 'docs',
        bool $debug = true,
    ) {
        parent::__construct($environment, $debug);
    }

    public function registerBundles(): iterable
    {
        return [
            new FrameworkBundle(),
            new DoctrineBundle(),
            new TwigBundle(),
            new TwigComponentBundle(),
            new UXIconsBundle(),
            new StimulusBundle(),
            new LiveComponentBundle(),

            new SylamentActionsBundle(),
            new SylamentFormsBundle(),
            new SylamentInfolistsBundle(),
            new SylamentNotificationsBundle(),
            new SylamentPanelsBundle(),
            new SylamentSchemasBundle(),
            new SylamentSupportBundle(),
            new SylamentTablesBundle(),
            new SylamentWidgetsBundle(),
        ];
    }

    public function getProjectDir(): string
    {
        return dirname(__DIR__);
    }

    /**
     * Keyed by the source root too: the container registers the page examples it holds.
     */
    public function getCacheDir(): string
    {
        return $this->getVarDir() . '/cache/' . $this->environment . '/' . hash('xxh3', $this->sourceRoot);
    }

    public function getLogDir(): string
    {
        return $this->getVarDir() . '/log';
    }

    /**
     * The page examples are routes too, so a page added under the source root, or a page's tag
     * marking one `no-preview`, rebuilds them.
     */
    public function loadRoutes(LoaderInterface $loader): RouteCollection
    {
        $routes = $this->loadConfiguredRoutes($loader);
        $routes->addResource($this->getSourceResource());

        return $routes;
    }

    /**
     * @return array<string, mixed>
     */
    protected function getKernelParameters(): array
    {
        $parameters = $this->getMicroKernelParameters();

        // Without it FrameworkBundle skips dumping `reference.php` into the config directory.
        unset($parameters['.kernel.config_dir']);

        return $parameters;
    }

    protected function build(ContainerBuilder $container): void
    {
        $container->setParameter('sylament_docs.source_root', $this->sourceRoot);
        $container->setParameter('sylament_docs.build_dir', $this->getVarDir() . '/build');
        $container->addResource($this->getSourceResource());
    }

    protected function configureRoutes(RoutingConfigurator $routes): void
    {
        $routes->import('@LiveComponentBundle/config/routes.php')->prefix('/_components');
        $routes->import('sylament_panels.route_loader', 'service');

        if ($this->environment === 'prod') {
            $routes->add('health', '/health')->controller(HealthController::class)->methods(['GET']);
        }
    }

    private function getVarDir(): string
    {
        return getenv('SYLAMENT_DOCS_VAR') ?: dirname(__DIR__, 3) . '/var/docs';
    }

    private function getSourceResource(): DirectoryResource
    {
        return new DirectoryResource($this->sourceRoot, '/\.(php|md)$/');
    }
}
