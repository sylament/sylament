<?php

declare(strict_types=1);

namespace Sylament\Tests\Infrastructure\Website;

use App\Panels\ClientsPanelProvider;
use App\Panels\PluginCommentsPanelProvider;
use App\Panels\ResourcesDiscoveryPanelProvider;
use ReflectionClass;
use RuntimeException;
use Sylament\Panels\PanelProvider;
use Sylament\Panels\Plugin;
use Sylament\Panels\Resources\Resource;
use Sylament\Tests\Infrastructure\WorkerDirectory;
use Sylament\Website\Database\FixtureDatabaseMiddleware;
use Sylament\Website\Example\ExampleClassLoader;
use Sylament\Website\Kernel;
use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\Argument\ServiceClosureArgument;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * The kernel of the testing pages' tests (`phpunit.docs-tests.dist.xml`): the docs app's own kernel,
 * in `docs`, where `framework.test` is on, configured as an application that followed Installation.
 * Every Live Component, resource and plugin the examples declare is a service, `App\Twig\Components\` is
 * named and templated as Symfony Flex's recipe sets it, a default `admin` panel holds what the panels
 * tests mount, the panels of {@see self::PANEL_PROVIDERS} serve beside it, and the database is a SQLite
 * file each test keeps across its requests.
 */
final class DocsTestsKernel extends Kernel
{
    /**
     * The default `admin` panel, then each panel provider the examples declare whose panel a test of
     * `panels/testing.md` mounts a page of with its `panelId`.
     *
     * @var list<class-string<PanelProvider>>
     */
    public const array PANEL_PROVIDERS = [
        DocsTestsPanelProvider::class,
        ResourcesDiscoveryPanelProvider::class,
        PluginCommentsPanelProvider::class,
        ClientsPanelProvider::class,
    ];

    /**
     * Takes none of the arguments `KernelTestCase` passes: its environment is one the docs app does not define.
     */
    public function __construct()
    {
        parent::__construct(self::sourceRoot(), 'docs', debug: true);
    }

    /**
     * The docs app's routes with the live components' prefixed by `/{_locale}`, as the Live Components
     * documentation's Installation does for a localised application.
     */
    protected function configureRoutes(RoutingConfigurator $routes): void
    {
        $routes->import('@LiveComponentBundle/config/routes.php')
            ->prefix('/{_locale}/_components')
            ->defaults(['_locale' => 'en'])
            ->requirements(['_locale' => '[a-z]{2}']);
        $routes->import('sylament_panels.route_loader', 'service');
    }

    public static function sourceRoot(): string
    {
        return realpath(dirname(__DIR__, 3) . '/docs/public') ?: throw new RuntimeException('The docs source root docs/public does not exist.');
    }

    /**
     * The run's own directory for the kernel's cache (as `SYLAMENT_DOCS_VAR`), the database and the
     * components' templates, so the compiler's `var/docs` and every other run stay untouched.
     */
    public static function directory(): string
    {
        return WorkerDirectory::path() . '/docs-tests';
    }

    public static function templatesDirectory(): string
    {
        return self::directory() . '/templates';
    }

    /**
     * Loaded after the docs app's own configuration, so each value here wins over it.
     */
    public function registerContainerConfiguration(LoaderInterface $loader): void
    {
        parent::registerContainerConfiguration($loader);

        $loader->load(static function (ContainerBuilder $container): void {
            $container->loadFromExtension('doctrine', [
                'dbal' => [
                    'memory' => false,
                    'path' => DocsTestDatabase::file(),
                ],
            ]);
            $container->loadFromExtension('twig_component', [
                'defaults' => [
                    'App\Twig\Components\\' => 'components/',
                ],
            ]);
            $container->loadFromExtension('twig', [
                'paths' => [
                    self::templatesDirectory() => null,
                ],
            ]);

            $container->removeDefinition(FixtureDatabaseMiddleware::class);
            $container->register(DocsTestDatabaseMiddleware::class, DocsTestDatabaseMiddleware::class)
                ->setArguments([
                    new ServiceClosureArgument(new Reference('doctrine')),
                    '%sylament_docs.source_root%/fixtures/Entity',
                ])
                ->addTag('doctrine.middleware', ['priority' => 50]);

            foreach (ExampleClassLoader::exportMap() as ['class' => $class, 'abstract' => $abstract]) {
                if (! $abstract && ! $container->hasDefinition($class) && self::isService($class)) {
                    $container->register($class, $class)
                        ->setAutowired(true)
                        ->setAutoconfigured(true);
                }
            }

            foreach (self::PANEL_PROVIDERS as $provider) {
                $container->register($provider, $provider)
                    ->setAutowired(true)
                    ->setAutoconfigured(true);
            }
        });
    }

    /**
     * The docs kernel registers only what a preview runs; an application registers every Live
     * Component, resource and plugin it declares.
     *
     * @param class-string $class
     */
    private static function isService(string $class): bool
    {
        return is_subclass_of($class, Resource::class)
            || is_subclass_of($class, Plugin::class)
            || new ReflectionClass($class)->getAttributes(AsLiveComponent::class) !== [];
    }
}
