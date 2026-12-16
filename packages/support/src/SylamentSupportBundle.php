<?php

declare(strict_types=1);

namespace Sylament\Support;

use Closure;
use InvalidArgumentException;
use RuntimeException;
use Sylament\Support\Checks\CheckRunner;
use Sylament\Support\Checks\StimulusSetupCheck;
use Sylament\Support\Colors\ColorManager;
use Sylament\Support\Commands\CheckCommand;
use Sylament\Support\Commands\Contracts\InstallsPanels;
use Sylament\Support\Commands\InstallCommand;
use Sylament\Support\Commands\InstalledPackageReader;
use Sylament\Support\Components\Component;
use Sylament\Support\Configuration\ComponentManager;
use Sylament\Support\Configuration\NullCurrentOverrides;
use Sylament\Support\Contracts\ConfiguresDefaults;
use Sylament\Support\Contracts\CurrentOverrides;
use Sylament\Support\Contracts\LoadingIndicator;
use Sylament\Support\DependencyInjection\Compiler\ComponentResolverPass;
use Sylament\Support\DependencyInjection\Compiler\PrivateServiceIdsPass;
use Sylament\Support\DependencyInjection\Compiler\RemoveTestOnlyServicesPass;
use Sylament\Support\DependencyInjection\Compiler\StaticInstancePass;
use Sylament\Support\DependencyInjection\Compiler\TwigComponentDecoratorPass;
use Sylament\Support\DependencyInjection\ComponentResolver;
use Sylament\Support\DependencyInjection\Contracts\StaticInstance;
use Sylament\Support\DependencyInjection\DefaultsConfiguratorRegistry;
use Sylament\Support\DependencyInjection\StaticInstanceRegistry;
use Sylament\Support\Evaluation\Invoker;
use Sylament\Support\Filesystem\FilesystemRegistry;
use Sylament\Support\Icons\IconFinder;
use Sylament\Support\Icons\IconManager;
use Sylament\Support\Twig\DefaultLoadingIndicator;
use Sylament\Support\Twig\Extension\AttributeExtension;
use Sylament\Support\Twig\Extension\ColorExtension;
use Sylament\Support\Twig\Extension\ComponentExtension;
use Sylament\Support\Twig\Extension\GridExtension;
use Sylament\Support\Twig\Extension\IconExtension;
use Sylament\Support\Twig\Extension\MarkupExtension;
use Sylament\Support\Twig\Extension\RenderHookExtension;
use Sylament\Support\Twig\RenderHookProvider;
use Sylament\Support\Twig\TemplateRenderer;
use Sylament\Support\Twig\ViewManager;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\Compiler\PassConfig;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\UX\Icons\IconRendererInterface;

use function Symfony\Component\DependencyInjection\Loader\Configurator\abstract_arg;
use function Symfony\Component\DependencyInjection\Loader\Configurator\inline_service;
use function Symfony\Component\DependencyInjection\Loader\Configurator\param;
use function Symfony\Component\DependencyInjection\Loader\Configurator\service;
use function Symfony\Component\DependencyInjection\Loader\Configurator\tagged_iterator;
use function Symfony\Component\DependencyInjection\Loader\Configurator\tagged_locator;

class SylamentSupportBundle extends SylamentBundle
{
    public const string COMPONENT_TAG = 'sylament.component';

    public const string CONFIGURES_DEFAULTS_TAG = 'sylament.configures_defaults';

    public const string RENDER_HOOK_PROVIDER_TAG = 'sylament.render_hook_provider';

    /**
     * The checks `sylament:check` runs, which only the definitions of Sylament's bundles carry: no autoconfiguration adds
     * it, so an application's class that implements the `@internal` `Check` is never collected.
     *
     * @internal
     */
    public const string CHECK_TAG = 'sylament.check';

    protected string $extensionAlias = 'sylament';

    private ?Closure $restoreComponentManager = null;

    public function build(ContainerBuilder $container): void
    {
        parent::build($container);

        $container->addCompilerPass(new StaticInstancePass());
        $container->addCompilerPass(new TwigComponentDecoratorPass(), priority: 5);
        $container->addCompilerPass(new ComponentResolverPass());
        $container->addCompilerPass(new RemoveTestOnlyServicesPass());
        $container->addCompilerPass(new PrivateServiceIdsPass(), PassConfig::TYPE_BEFORE_REMOVING, -128);

        $container->registerForAutoconfiguration(Component::class)
            ->addTag(self::COMPONENT_TAG);

        $container->registerForAutoconfiguration(ConfiguresDefaults::class)
            ->addTag(self::CONFIGURES_DEFAULTS_TAG);

        $container->registerForAutoconfiguration(RenderHookProvider::class)
            ->addTag(self::RENDER_HOOK_PROVIDER_TAG);
    }

    public function boot(): void
    {
        parent::boot();

        $this->bootStaticInstances();
        $this->restoreComponentManager = ComponentManager::getInstance()->checkpoint();
        $this->configureDefaults();
    }

    public function shutdown(): void
    {
        parent::shutdown();

        if ($this->restoreComponentManager instanceof Closure && $this->container?->initialized('cache_warmer') === true) {
            ($this->restoreComponentManager)();
        } else {
            ComponentManager::unsetInstance();
        }

        $this->restoreComponentManager = null;
    }

    public function configure(DefinitionConfigurator $definition): void
    {
        $definition->rootNode()
            ->children()
                ->arrayNode('colors')
                    ->info('Color palettes keyed by name, e.g. "primary: \'#7c3aed\'" or an explicit shade map.')
                    ->normalizeKeys(false)
                    ->variablePrototype()->end()
                ->end()
                ->arrayNode('icons')
                    ->info('Icon overrides keyed by alias, e.g. "modal.close-button: lucide:x".')
                    ->normalizeKeys(false)
                    ->scalarPrototype()->end()
                ->end()
                ->arrayNode('stylesheets')
                    ->info('App-wide stylesheets keyed by package, then by id, each an AssetMapper logical path or a URL, e.g. "acme/blog: { blog: \'@acme/blog/styles/blog.css\' }"; false drops the sheet a plugin registered under that id.')
                    ->normalizeKeys(false)
                    ->validate()
                        ->always($this->assertStylesheetKeysAreStrings(...))
                    ->end()
                    ->arrayPrototype()
                        ->normalizeKeys(false)
                        ->scalarPrototype()
                            ->validate()
                                ->ifTrue(static fn(mixed $path): bool => $path === false)
                                ->thenUnset()
                            ->end()
                            ->validate()
                                ->ifTrue(static fn(mixed $path): bool => !is_string($path))
                                ->thenInvalid('A stylesheet is an AssetMapper logical path or a URL, or false to drop the one a plugin registered under that id, not %s.')
                            ->end()
                        ->end()
                    ->end()
                ->end()
                ->scalarNode('default_filesystem_disk')
                    ->info('The flysystem storage name file uploads and image columns use when a component names none, e.g. "public.storage".')
                    ->defaultNull()
                ->end()
                ->integerNode('temporary_file_url_expiry_minutes')
                    ->info('How long a temporary URL minted for a private file stays valid.')
                    ->defaultValue(30)
                    ->min(1)
                ->end()
            ->end();
    }

    /**
     * @param array<array-key, array<array-key, mixed>> $packages
     *
     * @return array<array-key, array<array-key, mixed>>
     */
    private function assertStylesheetKeysAreStrings(array $packages): array
    {
        foreach ($packages as $package => $sheets) {
            foreach ([$package, ...array_keys($sheets)] as $key) {
                if (is_int($key)) {
                    throw new InvalidArgumentException(sprintf('The stylesheet key %d is a number: each sheet is keyed by package, then by id, both strings (e.g. "acme/blog: { blog: \'@acme/blog/blog.css\' }"), so a list or a numeric key names neither.', $key));
                }
            }
        }

        return $packages;
    }

    /**
     * @param array{colors?: array<string, array<int, string>|string>, icons?: array<string, string>, stylesheets?: array<string, array<string, string>>, default_filesystem_disk: string|null, temporary_file_url_expiry_minutes: int} $config
     */
    public function loadExtension(array $config, ContainerConfigurator $configurator, ContainerBuilder $container): void
    {
        $this->configureServices(
            $configurator,
            $config['colors'] ?? [],
            $config['icons'] ?? [],
            $config['stylesheets'] ?? [],
            $config['default_filesystem_disk'],
            $config['temporary_file_url_expiry_minutes'],
        );
    }

    public function prependExtension(ContainerConfigurator $configurator, ContainerBuilder $container): void
    {
        $this->prependAssetMapper($container);
    }

    private function bootStaticInstances(): void
    {
        $container = $this->container;
        if (!$container instanceof ContainerInterface) {
            throw new RuntimeException('SylamentSupportBundle booted without a container; static instances cannot boot.');
        }

        $registry = $container->get(StaticInstanceRegistry::class);
        if (!$registry instanceof StaticInstanceRegistry) {
            throw new RuntimeException(sprintf('The "%s" service is not a static instance registry.', StaticInstanceRegistry::class));
        }

        $registry->bootStaticInstances();
    }

    private function configureDefaults(): void
    {
        $container = $this->container;
        if (!$container instanceof ContainerInterface) {
            throw new RuntimeException('SylamentSupportBundle booted without a container; defaults cannot be configured.');
        }

        $registry = $container->get(DefaultsConfiguratorRegistry::class);
        if (!$registry instanceof DefaultsConfiguratorRegistry) {
            throw new RuntimeException(sprintf('The "%s" service is not a defaults configurator registry.', DefaultsConfiguratorRegistry::class));
        }

        $registry->configureDefaults();
    }

    /**
     * @param array<string, array<int, string>|string> $colors
     * @param array<string, string> $icons
     * @param array<string, array<string, string>> $stylesheets
     */
    private function configureServices(
        ContainerConfigurator $configurator,
        array $colors,
        array $icons,
        array $stylesheets,
        ?string $defaultFilesystemDisk,
        int $temporaryFileUrlExpiryMinutes,
    ): void {
        $services = $configurator->services();

        $services
            ->load(__NAMESPACE__ . '\\Components\\', __DIR__ . '/Components/*.php')
            ->autowire()
            ->autoconfigure();

        // `ColorManager` resolves a policy from the service container by class-string, and a
        // private service is not reachable through `Container::get()`, so every glob stays public.
        $services
            ->load(__NAMESPACE__ . '\\Colors\\Components\\', __DIR__ . '/Colors/Components/*.php')
            ->autowire()
            ->public();

        $services
            ->load(__NAMESPACE__ . '\\Colors\\Components\\', __DIR__ . '/Colors/Components/*/*.php')
            ->autowire()
            ->public();

        $services
            ->load(__NAMESPACE__ . '\\Colors\\Components\\', __DIR__ . '/Colors/Components/*/*/*.php')
            ->autowire()
            ->public();

        $services
            ->set('sylament_support.static_instance_registry', StaticInstanceRegistry::class)
            ->args([
                '$services' => tagged_iterator(StaticInstance::class),
            ])
            ->alias(StaticInstanceRegistry::class, 'sylament_support.static_instance_registry')
            ->public();

        $services
            ->set('sylament_support.defaults_configurator_registry', DefaultsConfiguratorRegistry::class)
            ->args([
                '$configurators' => tagged_iterator(self::CONFIGURES_DEFAULTS_TAG),
            ])
            ->alias(DefaultsConfiguratorRegistry::class, 'sylament_support.defaults_configurator_registry')
            ->public();

        $services
            ->load(__NAMESPACE__ . '\\Twig\\Components\\', __DIR__ . '/Twig/Components/')
            ->autowire()
            ->autoconfigure();

        $services
            ->set('sylament_support.loading_indicator', DefaultLoadingIndicator::class)
            ->alias(LoadingIndicator::class, 'sylament_support.loading_indicator');

        $services
            ->set('sylament_support.attribute_extension', AttributeExtension::class)
            ->tag('twig.extension');

        $services
            ->set('sylament_support.color_extension', ColorExtension::class)
            ->autowire()
            ->arg('$stylesheets', $stylesheets)
            ->tag('twig.extension')
            ->alias(ColorExtension::class, 'sylament_support.color_extension');

        $services
            ->set('sylament_support.component_extension', ComponentExtension::class)
            ->tag('twig.extension')
            ->alias(ComponentExtension::class, 'sylament_support.component_extension');

        $services
            ->set('sylament_support.grid_extension', GridExtension::class)
            ->tag('twig.extension');

        $services
            ->set('sylament_support.icon_extension', IconExtension::class)
            ->autowire()
            ->tag('twig.extension')
            ->alias(IconExtension::class, 'sylament_support.icon_extension');

        $services
            ->set('sylament_support.markup_extension', MarkupExtension::class)
            ->tag('twig.extension');

        $services
            ->set('sylament_support.template_renderer', TemplateRenderer::class)
            ->autowire()
            ->tag('kernel.reset', ['method' => 'reset'])
            ->alias(TemplateRenderer::class, 'sylament_support.template_renderer');

        $services
            ->set('sylament_support.render_hook_extension', RenderHookExtension::class)
            ->tag('twig.extension');

        $services
            ->set('sylament_support.view_manager', ViewManager::class)
            ->args([
                '$providers' => tagged_iterator(self::RENDER_HOOK_PROVIDER_TAG),
                '$invoker' => service(Invoker::class),
                '$templateRenderer' => service(TemplateRenderer::class),
                '$currentOverrides' => service(CurrentOverrides::class),
            ])
            ->tag('twig.runtime')
            ->alias(ViewManager::class, 'sylament_support.view_manager');

        $services
            ->set('sylament_support.null_current_overrides', NullCurrentOverrides::class)
            ->alias(CurrentOverrides::class, 'sylament_support.null_current_overrides');

        $services
            ->set('sylament_support.invoker', Invoker::class)
            ->args([
                service('service_container'),
                abstract_arg('the ids of the private services, which PrivateServiceIdsPass sets'),
            ])
            ->alias(Invoker::class, 'sylament_support.invoker');

        $services
            ->set('sylament_support.color_manager', ColorManager::class)
            ->args([
                '$container' => service('service_container'),
                '$currentOverrides' => service(CurrentOverrides::class),
            ])
            ->call('register', [$colors])
            ->tag('kernel.reset', ['method' => 'reset'])
            ->alias(ColorManager::class, 'sylament_support.color_manager');

        $services
            ->set('sylament_support.component_manager', ComponentManager::class)
            ->factory(ComponentManager::resolve(...))
            ->tag('kernel.reset', ['method' => 'reset'])
            ->alias(ComponentManager::class, 'sylament_support.component_manager');

        $services
            ->set('sylament_support.icon_manager', IconManager::class)
            ->args([
                '$renderer' => service(IconRendererInterface::class)->nullOnInvalid(),
                '$currentOverrides' => service(CurrentOverrides::class),
            ])
            ->call('register', [$icons])
            ->alias(IconManager::class, 'sylament_support.icon_manager');

        $services
            ->set('sylament_support.icon_finder', IconFinder::class)
            ->args([
                '$configuredIcons' => $icons,
                '$bundlesMetadata' => param('kernel.bundles_metadata'),
            ])
            ->tag('ux_icons.finder');

        $services
            ->set('sylament_support.filesystem_registry', FilesystemRegistry::class)
            ->args([
                '$storages' => tagged_locator('flysystem.storage', 'storage'),
                '$defaultDiskName' => $defaultFilesystemDisk,
                '$temporaryUrlExpiryMinutes' => $temporaryFileUrlExpiryMinutes,
            ])
            ->alias(FilesystemRegistry::class, 'sylament_support.filesystem_registry');

        $services
            ->set('sylament_support.component_resolver', ComponentResolver::class)
            ->args([
                '$components' => null,
            ])
            ->alias(ComponentResolver::class, 'sylament_support.component_resolver');

        $services
            ->load(__NAMESPACE__ . '\\Checks\\', __DIR__ . '/Checks/*Check.php')
            ->exclude([__DIR__ . '/Checks/Check.php'])
            ->autowire()
            ->tag(self::CHECK_TAG);

        $services
            ->set('sylament_support.check_runner', CheckRunner::class)
            ->args([
                '$checks' => tagged_iterator(self::CHECK_TAG),
                '$projectDirectory' => param('kernel.project_dir'),
                '$bundles' => param('kernel.bundles'),
                '$environment' => param('kernel.environment'),
                '$isDebug' => param('kernel.debug'),
                '$importMapConfigReader' => service('asset_mapper.importmap.config_reader'),
                '$assetMapperRepository' => service('asset_mapper.repository'),
                '$router' => service('router'),
                '$installedPackageReader' => inline_service(InstalledPackageReader::class),
            ]);

        $services
            ->set('sylament_support.check_command', CheckCommand::class)
            ->args(['$checkRunner' => service('sylament_support.check_runner')])
            ->tag('console.command');

        $services
            ->set('sylament_support.install_command', InstallCommand::class)
            ->args([
                '$projectDirectory' => param('kernel.project_dir'),
                '$importMapManager' => service('asset_mapper.importmap.manager'),
                '$importMapConfigReader' => service('asset_mapper.importmap.config_reader'),
                '$installedPackageReader' => inline_service(InstalledPackageReader::class),
                '$checkRunner' => service('sylament_support.check_runner'),
                '$stimulusSetupCheck' => service(StimulusSetupCheck::class),
                '$panelInstaller' => service(InstallsPanels::class)->nullOnInvalid(),
            ])
            ->tag('console.command');
    }
}
