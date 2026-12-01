<?php

declare(strict_types=1);

namespace Sylament\Panels;

use Sylament\Panels\Commands\InstallCommand;
use Sylament\Panels\Commands\InstalledPackageReader;
use Sylament\Panels\Contracts\Plugin;
use Sylament\Panels\Controllers\PageController;
use Sylament\Panels\Controllers\RedirectToHomeController;
use Sylament\Panels\DependencyInjection\Compiler\GlobalSearchProviderPass;
use Sylament\Panels\DependencyInjection\Compiler\PageComponentPass;
use Sylament\Panels\DependencyInjection\Compiler\PluginResolverPass;
use Sylament\Panels\DependencyInjection\Compiler\RelationManagerComponentPass;
use Sylament\Panels\DependencyInjection\Compiler\ResourcePass;
use Sylament\Panels\DependencyInjection\DiscoverableComponents;
use Sylament\Panels\DependencyInjection\PluginResolver;
use Sylament\Panels\EventListener\BootCurrentPanelListener;
use Sylament\Panels\GlobalSearch\GlobalSearchProviderRegistry;
use Sylament\Panels\GlobalSearch\Providers\Contracts\GlobalSearchProvider;
use Sylament\Panels\GlobalSearch\Providers\DefaultGlobalSearchProvider;
use Sylament\Panels\Icons\PanelIconFinder;
use Sylament\Panels\Pages\Dashboard;
use Sylament\Panels\Pages\Page;
use Sylament\Panels\Resources\RelationManagers\RelationGroup;
use Sylament\Panels\Resources\RelationManagers\RelationManager;
use Sylament\Panels\Resources\Resource;
use Sylament\Panels\Resources\ResourceRegistry;
use Sylament\Panels\Routing\PanelRouteLoader;
use Sylament\Panels\Twig\Extension\PanelExtension;
use Sylament\Support\SylamentBundle;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\KernelEvents;

use function Symfony\Component\DependencyInjection\Loader\Configurator\inline_service;
use function Symfony\Component\DependencyInjection\Loader\Configurator\param;
use function Symfony\Component\DependencyInjection\Loader\Configurator\service;
use function Symfony\Component\DependencyInjection\Loader\Configurator\tagged_iterator;

class SylamentPanelsBundle extends SylamentBundle
{
    public const string PANEL_PROVIDER_TAG = 'sylament.panels.panel_provider';

    public const string PAGE_TAG = 'sylament.panels.page';

    public const string RESOURCE_TAG = 'sylament.panels.resource';

    public const string RELATION_MANAGER_TAG = 'sylament.panels.relation_manager';

    public const string GLOBAL_SEARCH_PROVIDER_TAG = 'sylament.panels.global_search_provider';

    public const string PLUGIN_TAG = 'sylament.panels.plugin';

    public function build(ContainerBuilder $container): void
    {
        parent::build($container);

        $container->registerForAutoconfiguration(PanelProvider::class)
            ->addTag(self::PANEL_PROVIDER_TAG);

        $container->registerForAutoconfiguration(Page::class)
            ->addTag(self::PAGE_TAG);

        $container->registerForAutoconfiguration(Resource::class)
            ->addTag(self::RESOURCE_TAG);

        $container->registerForAutoconfiguration(GlobalSearchProvider::class)
            ->addTag(self::GLOBAL_SEARCH_PROVIDER_TAG);

        $container->registerForAutoconfiguration(RelationManager::class)
            ->addTag(self::RELATION_MANAGER_TAG);

        $container->registerForAutoconfiguration(Plugin::class)
            ->addTag(self::PLUGIN_TAG);

        $container->addCompilerPass(new PageComponentPass(), priority: 10);
        $container->addCompilerPass(new RelationManagerComponentPass(), priority: 10);
        $container->addCompilerPass(new ResourcePass(), priority: 10);
        $container->addCompilerPass(new GlobalSearchProviderPass(), priority: 10);
        $container->addCompilerPass(new PluginResolverPass());
    }

    /**
     * @param array<string, mixed> $config
     */
    public function loadExtension(array $config, ContainerConfigurator $configurator, ContainerBuilder $container): void
    {
        $configurator->services()
            ->load(__NAMESPACE__ . '\\Navigation\\', __DIR__ . '/Navigation/*.php')
                ->exclude([__DIR__ . '/Navigation/NavigationBuilder.php'])
                ->autowire()
                ->autoconfigure()
            ->set(RelationGroup::class)
                ->autowire()
                ->autoconfigure()
            ->set(Panel::class)
                ->autowire()
                ->autoconfigure()
            ->set(PanelRegistry::class)
                ->args([tagged_iterator(self::PANEL_PROVIDER_TAG)])
            ->set(ResourceRegistry::class)
            ->set(DiscoverableComponents::class)
                ->args(['$resources' => [], '$pages' => []])
            ->set(GlobalSearchProviderRegistry::class)
            ->set(DefaultGlobalSearchProvider::class)
                ->autowire()
                ->autoconfigure()
            ->set(CurrentPanel::class)
                ->autowire()
            ->set('sylament_panels.plugin_resolver', PluginResolver::class)
                ->args([
                    '$plugins' => null,
                    '$currentPanel' => service(CurrentPanel::class),
                    '$registry' => service(PanelRegistry::class),
                ])
            ->set('sylament_panels.current_overrides', CurrentPanelOverrides::class)
                ->decorate('sylament_support.null_current_overrides')
                ->args([
                    '$currentPanel' => service(CurrentPanel::class),
                    '$registry' => service(PanelRegistry::class),
                    '$inner' => service('.inner'),
                ])
            ->set('sylament_panels.icon_finder', PanelIconFinder::class)
                ->args([service(PanelRegistry::class)])
                ->tag('ux_icons.finder')
            ->set('sylament_panels.panel_extension', PanelExtension::class)
                ->args([service(CurrentPanel::class)])
                ->tag('twig.extension')
            ->set(Dashboard::class)
                ->autowire()
                ->autoconfigure()
            ->set(PageController::class)
                ->autowire()
                ->tag('controller.service_arguments')
            ->set(RedirectToHomeController::class)
                ->autowire()
                ->tag('controller.service_arguments')
            ->set('sylament_panels.boot_current_panel_listener', BootCurrentPanelListener::class)
                ->autowire()
                ->tag('kernel.event_listener', ['event' => KernelEvents::CONTROLLER])
            ->set('sylament_panels.route_loader', PanelRouteLoader::class)
                ->autowire()
                ->args([
                    '$routeFileLoader' => service('routing.loader.php'),
                    '$environment' => param('kernel.environment'),
                ])
                ->tag('routing.route_loader')
            ->set('sylament_panels.install_command', InstallCommand::class)
                ->args([
                    '$projectDirectory' => param('kernel.project_dir'),
                    '$importMapManager' => service('asset_mapper.importmap.manager'),
                    '$importMapConfigReader' => service('asset_mapper.importmap.config_reader'),
                    '$router' => service('router'),
                    '$panelRegistry' => service(PanelRegistry::class),
                    '$installedPackageReader' => inline_service(InstalledPackageReader::class),
                ])
                ->tag('console.command')
            ->load(__NAMESPACE__ . '\\Twig\\Components\\', __DIR__ . '/Twig/Components/')
                ->autowire()
                ->autoconfigure();
    }

    public function prependExtension(ContainerConfigurator $configurator, ContainerBuilder $container): void
    {
        $this->prependAssetMapper($container);
    }
}
