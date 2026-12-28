<?php

declare(strict_types=1);

use Sylament\Panels\Auth\AccountLimiter;
use Sylament\Panels\Auth\AccountUsers;
use Sylament\Panels\Checks\PanelCheckRunner;
use Sylament\Panels\Commands\MakeThemeCommand;
use Sylament\Panels\Commands\PanelInstaller;
use Sylament\Panels\Navigation\NavigationBuilder;
use Sylament\Panels\Navigation\NavigationItem;
use Sylament\Panels\Pages\Dashboard;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelRegistry;
use Sylament\Panels\Resources\RelationManagers\RelationGroup;
use Sylament\Panels\Resources\ResourceRegistry;
use Sylament\Panels\SylamentPanelsBundle;
use Sylament\Panels\Twig\Components\GlobalSearch;
use Sylament\Support\Checks\Check;
use Sylament\Support\Commands\Contracts\InstallsPanels;
use Sylament\Support\SylamentSupportBundle;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\MakerBundle\MakerBundle;
use Symfony\Bundle\MakerBundle\MakerInterface;
use Symfony\Component\AssetMapper\AssetMapperInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBag;
use Symfony\Component\HttpFoundation\RequestStack;

it('registers the panel, the dashboard, the relation group, every navigation object and every Twig component as services, so make() builds each through the container', function (): void {
    $root = dirname(__DIR__, 3) . '/packages/panels/src';
    $classes = [Panel::class, Dashboard::class, RelationGroup::class];

    foreach ([...glob("{$root}/Navigation/*.php") ?: [], ...glob("{$root}/Twig/Components/*.php") ?: []] as $path) {
        $classes[] = 'Sylament\Panels\\' . str_replace('/', '\\', mb_substr($path, mb_strlen($root) + 1, -4));
    }

    // The navigation builder is no component: the panel builds one with `new` for each evaluation of its closure.
    $classes = array_values(array_diff($classes, [NavigationBuilder::class]));

    expect($classes)->toContain(NavigationItem::class, GlobalSearch::class)
        ->and(array_values(array_filter($classes, fn(string $class): bool => !$this::getContainer()->has($class))))->toBe([]);
});

it('serves every controller its manifest names through AssetMapper as @sylament/panels', function (): void {
    $workspace = dirname(__DIR__, 3) . '/packages/panels/assets';
    $manifest = json_decode((string) file_get_contents("{$workspace}/package.json"), true, flags: JSON_THROW_ON_ERROR);
    $assets = $this::getContainer()->get(AssetMapperInterface::class);

    expect(array_map(
        static fn(array $controller): ?string => $assets->getAssetFromSourcePath("{$workspace}/{$controller['main']}")?->logicalPath,
        $manifest['symfony']['controllers'],
    ))->toBe([
        'global-search' => '@sylament/panels/controllers/global_search_controller.js',
        'sidebar' => '@sylament/panels/controllers/sidebar_controller.js',
        'spa' => '@sylament/panels/controllers/spa_controller.js',
        'unsaved-changes' => '@sylament/panels/controllers/unsaved_changes_controller.js',
    ]);
});

it("names the tags an application's classes carry by the values row C2 promises", function (): void {
    expect([
        SylamentPanelsBundle::PANEL_PROVIDER_TAG,
        SylamentPanelsBundle::PAGE_TAG,
        SylamentPanelsBundle::RESOURCE_TAG,
        SylamentPanelsBundle::RELATION_MANAGER_TAG,
        SylamentPanelsBundle::GLOBAL_SEARCH_PROVIDER_TAG,
        SylamentPanelsBundle::AVATAR_PROVIDER_TAG,
    ])->toBe([
        'sylament.panels.panel_provider',
        'sylament.panels.page',
        'sylament.panels.resource',
        'sylament.panels.relation_manager',
        'sylament.panels.global_search_provider',
        'sylament.panels.avatar_provider',
    ]);
});

it("tags each check that reads the panels with support's check tag, leaving no autoconfiguration, decorates support's runner with one that reads the panels, and provides support's install command with the panels' half", function (): void {
    $container = new ContainerBuilder(new ParameterBag(['kernel.environment' => 'test', 'kernel.bundles' => []]));
    $bundle = new SylamentPanelsBundle();

    $bundle->build($container);
    $bundle->getContainerExtension()?->load([], $container);

    $expected = array_map(
        static fn(string $path): string => 'Sylament\\Panels\\Checks\\' . basename($path, '.php'),
        glob(dirname(__DIR__, 3) . '/packages/panels/src/Checks/*Check.php') ?: [],
    );
    $tagged = array_keys($container->findTaggedServiceIds(SylamentSupportBundle::CHECK_TAG));
    sort($tagged);
    sort($expected);

    expect($tagged)->not->toBeEmpty()
        ->and($tagged)->toBe($expected)
        ->and(array_filter($tagged, static fn(string $id): bool => $container->getDefinition($id)->isAutoconfigured()))->toBe([])
        ->and($container->getAutoconfiguredInstanceof())->not->toHaveKey(Check::class)
        ->and($container->getDefinition('sylament_panels.check_runner')->getClass())->toBe(PanelCheckRunner::class)
        ->and($container->getDefinition('sylament_panels.check_runner')->getDecoratedService()[0] ?? null)->toBe('sylament_support.check_runner')
        ->and((string) $container->getAlias(InstallsPanels::class))->toBe('sylament_panels.panel_installer')
        ->and($container->getDefinition('sylament_panels.panel_installer')->getClass())->toBe(PanelInstaller::class);
});

it('hands the account limiter and the route loader null for the rate limiter and the mailer a kernel lacks, and tells the loader it runs no SecurityBundle', function (): void {
    $parameters = new ParameterBag(['kernel.environment' => 'test', 'kernel.bundles' => []]);
    $loaded = new ContainerBuilder($parameters);
    new SylamentPanelsBundle()->getContainerExtension()?->load([], $loaded);

    $container = new ContainerBuilder($parameters);
    $limiter = $container->setDefinition(AccountLimiter::class, $loaded->getDefinition(AccountLimiter::class))->setPublic(true);
    $loader = $container->setDefinition('sylament_panels.route_loader', $loaded->getDefinition('sylament_panels.route_loader'))->setPublic(true);

    foreach ([RequestStack::class, AccountUsers::class, PanelRegistry::class, ResourceRegistry::class, 'routing.loader.php'] as $id) {
        $container->register($id)->setSynthetic(true);
    }

    $container->compile();

    expect($limiter->getArgument(0))->toBeNull()
        ->and(array_slice($loader->getArguments(), 4))->toBe([false, null, null]);
});

it('registers the makers only in a kernel that runs MakerBundle, each under a dotted id with its class', function (array $bundles, array $makers): void {
    $container = new ContainerBuilder(new ParameterBag(['kernel.environment' => 'test', 'kernel.bundles' => $bundles]));

    new SylamentPanelsBundle()->getContainerExtension()?->load([], $container);

    $registered = [];

    foreach (array_keys($container->findTaggedServiceIds('maker.command')) as $id) {
        $class = $container->getDefinition($id)->getClass();
        $registered[$id] = (is_string($class) && is_subclass_of($class, MakerInterface::class)) ? $class::getCommandName() : $class;
    }

    expect($registered)->toBe($makers);
})->with([
    'MakerBundle installed but not in the kernel' => [['FrameworkBundle' => FrameworkBundle::class], []],
    'MakerBundle in the kernel' => [['FrameworkBundle' => FrameworkBundle::class, 'MakerBundle' => MakerBundle::class], [
        'sylament_panels.make_panel_command' => 'make:sylament-panel',
        'sylament_panels.make_resource_command' => 'make:sylament-resource',
        'sylament_panels.make_page_command' => 'make:sylament-page',
        'sylament_panels.make_relation_manager_command' => 'make:sylament-relation-manager',
        'sylament_panels.make_theme_command' => 'make:sylament-theme',
    ]],
]);

it('compiles the makers in a kernel that runs MakerBundle without DoctrineBundle, wiring each Doctrine maker no registry', function (): void {
    $container = new ContainerBuilder(new ParameterBag([
        'kernel.environment' => 'test',
        'kernel.project_dir' => '/project',
        'twig.default_path' => '/project/templates',
        'kernel.bundles' => ['MakerBundle' => MakerBundle::class],
    ]));

    new SylamentPanelsBundle()->getContainerExtension()?->load([], $container);

    $makers = array_keys($container->findTaggedServiceIds('maker.command'));
    $container->setAliases([]);

    foreach (array_keys($container->getDefinitions()) as $id) {
        if (($id !== 'service_container') && (! in_array($id, $makers, true))) {
            $container->removeDefinition($id);
        }
    }

    $container->register(PanelRegistry::class)->setSynthetic(true);
    $container->register('sylament_panels.panel_installer')->setSynthetic(true);

    foreach ($makers as $id) {
        $container->getDefinition($id)->setPublic(true);
    }

    $container->compile();

    expect($makers)->toHaveCount(5)
        ->and(array_map(static fn(string $id): mixed => $container->getDefinition($id)->getArgument(1), [
            'sylament_panels.make_resource_command',
            'sylament_panels.make_page_command',
            'sylament_panels.make_relation_manager_command',
        ]))->toBe([null, null, null]);
});

it("tells the theme maker whether the kernel runs symfonycasts/tailwind-bundle, by the bundle's class", function (array $bundles, bool $expected): void {
    $container = new ContainerBuilder(new ParameterBag(['kernel.environment' => 'test', 'kernel.bundles' => $bundles]));

    new SylamentPanelsBundle()->getContainerExtension()?->load([], $container);

    expect($container->getDefinition('sylament_panels.make_theme_command')->getArgument('$hasTailwindBundle'))->toBe($expected)
        ->and($container->getDefinition('sylament_panels.make_theme_command')->getClass())->toBe(MakeThemeCommand::class);
})->with([
    'a kernel that runs it' => [['MakerBundle' => MakerBundle::class, 'SymfonycastsTailwindBundle' => 'Symfonycasts\\TailwindBundle\\SymfonycastsTailwindBundle'], true],
    'a kernel that does not' => [['MakerBundle' => MakerBundle::class], false],
]);

it('builds every maker the kernel registers, each as the command MakerBundle lists it', function (string $name): void {
    $application = new Application($this::$kernel);
    $definition = $application->find($name)->getDefinition();

    expect($definition->hasOption('force'))->toBeTrue();
})->with(['make:sylament-panel', 'make:sylament-resource', 'make:sylament-page', 'make:sylament-relation-manager', 'make:sylament-theme']);
