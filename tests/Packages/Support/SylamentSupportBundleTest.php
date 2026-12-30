<?php

declare(strict_types=1);

use Sylament\Schemas\Components\Html;
use Sylament\Support\Checks\Check;
use Sylament\Support\Colors\Color;
use Sylament\Support\Colors\ColorManager;
use Sylament\Support\Colors\Components\InputComponent\WrapperComponent\IconComponent;
use Sylament\Support\Colors\Components\ModalComponent\IconComponent as ModalIconComponent;
use Sylament\Support\Commands\CheckCommand;
use Sylament\Support\Commands\Contracts\InstallsPanels;
use Sylament\Support\Commands\InstallCommand;
use Sylament\Support\Configuration\ComponentManager;
use Sylament\Support\DependencyInjection\ComponentResolver;
use Sylament\Support\Icons\IconManager;
use Sylament\Support\SylamentSupportBundle;
use Sylament\Tests\Fixtures\Schemas\DefaultedHtml;
use Sylament\Tests\Fixtures\Support\Selectors as SupportSelectors;
use Sylament\Tests\Infrastructure\WorkerDirectory;
use Symfony\Component\AssetMapper\AssetMapperInterface;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBag;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\UX\Icons\IconRendererInterface;

it('registers the palettes under sylament.colors, a dashed name kept as written', function (): void {
    $this::bootKernel(['environment' => 'registered_colors']);

    $colors = $this::getContainer()->get(ColorManager::class);

    expect($colors->getColor('brand'))->toBe(Color::generatePalette('#7c3aed'))
        ->and($colors->getColor('brand-alt'))->toBe(Color::Rose)
        ->and($colors->getColor('brand_alt'))->toBeNull();
});

it('registers the icon overrides under sylament.icons, a dashed alias kept as written, a later registration winning', function (): void {
    $this::bootKernel(['environment' => 'registered_icons']);

    $modal = fn(): Crawler => $this->renderTwigComponent('SylamentSupport:Modal', ['heading' => 'Delete order'])->crawler();

    expect($modal())->toContainElement(SupportSelectors::MODAL_CLOSE_BUTTON . ' svg', 'Heart');

    $this::getContainer()->get(IconManager::class)->register(['modal.close-button' => 'support:star']);

    expect($modal())->toContainElement(SupportSelectors::MODAL_CLOSE_BUTTON . ' svg', 'Star');
});

it('merges sylament.stylesheets plugin layer first, the application replacing a path by key and dropping one with false, dashed names kept as written', function (): void {
    $container = new ContainerBuilder(new ParameterBag(['kernel.environment' => 'test']));
    new SylamentSupportBundle()->getContainerExtension()?->load([
        ['stylesheets' => ['acme/studio-theme' => [
            'studio-theme' => '@acme/studio-theme/theme.css',
            'studio-print' => '@acme/studio-theme/print.css',
            'studio-extra' => '@acme/studio-theme/extra.css',
        ]]],
        ['stylesheets' => [
            'app' => ['app-sheet' => 'styles/app.css'],
            'acme/studio-theme' => ['studio-print' => 'styles/print.css', 'studio-extra' => false],
        ]],
    ], $container);

    expect($container->getDefinition('sylament_support.color_extension')->getArgument('$stylesheets'))->toBe([
        'acme/studio-theme' => ['studio-theme' => '@acme/studio-theme/theme.css', 'studio-print' => 'styles/print.css'],
        'app' => ['app-sheet' => 'styles/app.css'],
    ]);
});

it('refuses a stylesheet that is neither a path nor false', function (): void {
    $extension = new SylamentSupportBundle()->getContainerExtension();

    expect(fn() => $extension?->load([['stylesheets' => ['acme/blog' => ['blog' => null]]]], new ContainerBuilder()))->toThrow(
        InvalidConfigurationException::class,
        'Invalid configuration for path "sylament.stylesheets.acme/blog.blog": A stylesheet is an AssetMapper logical path or a URL, or false to drop the one a plugin registered under that id, not null.',
    );
});

it('refuses a stylesheet keyed by a number, naming it, since each sheet is keyed by package then by id', function (array $stylesheets): void {
    $extension = new SylamentSupportBundle()->getContainerExtension();

    expect(fn() => $extension?->load([['stylesheets' => $stylesheets]], new ContainerBuilder()))->toThrow(
        InvalidConfigurationException::class,
        'Invalid configuration for path "sylament.stylesheets": The stylesheet key 0 is a number: each sheet is keyed by package, then by id',
    );
})->with([
    'a numeric id' => [['acme/blog' => ['@acme/blog/blog.css']]],
    'a numeric package' => [[['blog' => '@acme/blog/blog.css']]],
]);

it("wires its icon manager's renderer null-on-invalid", function (): void {
    $container = new ContainerBuilder(new ParameterBag(['kernel.environment' => 'test']));
    new SylamentSupportBundle()->getContainerExtension()?->load([], $container);

    $renderer = $container->getDefinition('sylament_support.icon_manager')->getArgument('$renderer');

    expect($renderer)->toBeInstanceOf(Reference::class)
        ->and((string) $renderer)->toBe(IconRendererInterface::class)
        ->and($renderer->getInvalidBehavior())->toBe(ContainerInterface::NULL_ON_INVALID_REFERENCE);
});

it('refuses a temporary file URL expiry under one minute', function (): void {
    $extension = new SylamentSupportBundle()->getContainerExtension();

    expect(fn() => $extension?->load([['temporary_file_url_expiry_minutes' => 0]], new ContainerBuilder()))->toThrow(
        InvalidConfigurationException::class,
        'The value 0 is too small for path "sylament.temporary_file_url_expiry_minutes". Should be greater than or equal to 1',
    );
});

it("tags every check class by the bundle's own definitions, leaving no autoconfiguration for an application's class that implements Check", function (): void {
    $container = new ContainerBuilder(new ParameterBag(['kernel.environment' => 'test', 'kernel.bundles' => [], 'kernel.debug' => true, 'kernel.project_dir' => dirname(__DIR__, 3), 'kernel.build_dir' => WorkerDirectory::path(), 'kernel.cache_dir' => WorkerDirectory::path()]));
    $bundle = new SylamentSupportBundle();

    $bundle->build($container);
    $bundle->getContainerExtension()?->load([], $container);

    $expected = array_values(array_map(
        static fn(string $path): string => 'Sylament\\Support\\Checks\\' . basename($path, '.php'),
        array_filter(glob(dirname(__DIR__, 3) . '/packages/support/src/Checks/*Check.php') ?: [], static fn(string $path): bool => basename($path) !== 'Check.php'),
    ));
    $tagged = array_keys($container->findTaggedServiceIds(SylamentSupportBundle::CHECK_TAG));
    sort($tagged);
    sort($expected);

    expect(SylamentSupportBundle::CHECK_TAG)->toBe('sylament.check')
        ->and($tagged)->toHaveCount(11)
        ->and($tagged)->toBe($expected)
        ->and(array_filter($tagged, static fn(string $id): bool => $container->getDefinition($id)->isAutoconfigured()))->toBe([])
        ->and($container->getAutoconfiguredInstanceof())->not->toHaveKey(Check::class)
        ->and($container->getDefinition('sylament_support.check_command')->getClass())->toBe(CheckCommand::class)
        ->and($container->getDefinition('sylament_support.check_command')->hasTag('console.command'))->toBeTrue();
});

it('wires sylament:install to the panels installer null-on-invalid, so a kernel without sylament/panels compiles it', function (): void {
    $container = new ContainerBuilder(new ParameterBag(['kernel.environment' => 'test', 'kernel.bundles' => [], 'kernel.debug' => true, 'kernel.project_dir' => dirname(__DIR__, 3), 'kernel.build_dir' => WorkerDirectory::path(), 'kernel.cache_dir' => WorkerDirectory::path()]));
    new SylamentSupportBundle()->getContainerExtension()?->load([], $container);

    $installer = $container->getDefinition('sylament_support.install_command')->getArgument('$panelInstaller');

    expect($container->getDefinition('sylament_support.install_command')->getClass())->toBe(InstallCommand::class)
        ->and($installer)->toBeInstanceOf(Reference::class)
        ->and((string) $installer)->toBe(InstallsPanels::class)
        ->and($installer->getInvalidBehavior())->toBe(ContainerInterface::NULL_ON_INVALID_REFERENCE);
});

it('registers every color policy public, at each depth its globs reach', function (): void {
    $root = dirname(__DIR__, 3) . '/packages/support/src/Colors/Components';
    $policies = [];

    foreach ([...glob("{$root}/*.php") ?: [], ...glob("{$root}/*/*.php") ?: [], ...glob("{$root}/*/*/*.php") ?: []] as $path) {
        $policies[] = 'Sylament\Support\Colors\Components\\' . str_replace('/', '\\', mb_substr($path, mb_strlen($root) + 1, -4));
    }

    $container = $this::getContainer()->get('service_container');

    expect($policies)->toContain(ModalIconComponent::class, IconComponent::class)
        ->and(array_values(array_filter($policies, fn(string $policy): bool => !$container->has($policy))))->toBe([]);
});

it('boots each static instance as its container service', function (): void {
    expect(ComponentResolver::resolve())->toBe($this::getContainer()->get(ComponentResolver::class));
});

it('starts every boot with an empty component manager', function (): void {
    Html::configureUsing(fn(Html $html): Html => $html->content("{$html->getContent()} configured"));

    $this::$kernel->shutdown();
    $this::$kernel->boot();

    expect($this::getContainer()->get(ComponentManager::class))->toBe(ComponentManager::getInstance())
        ->and($this->renderViewComponent(Html::make('made'))->text())->toBe('made');
});

it('keeps a configureUsing() made before the kernel boots, on a cold container as on a warm one', function (bool $cold): void {
    $this::ensureKernelShutdown();
    $this::$kernel = null;

    if ($cold) {
        new Filesystem()->remove(WorkerDirectory::path() . '/cache');
    }

    Html::configureUsing(fn(Html $html): Html => $html->content("{$html->getContent()} configured"));
    $manager = ComponentManager::getInstance();

    $this::bootKernel();

    expect($this::getContainer()->get(ComponentManager::class))->toBe($manager)
        ->and(ComponentManager::getInstance())->toBe($manager)
        ->and($this->renderViewComponent(Html::make('made'))->text())->toBe('made configured')
        ->and($this->renderViewComponent(DefaultedHtml::make('made'))->text())->toBe('made configured, defaulted in the test environment');
})->with([
    'cold' => true,
    'warm' => false,
]);

describe('ConfiguresDefaults', function (): void {
    it('applies the defaults a service registers, its constructor services included, to a component made after boot', function (): void {
        expect($this->renderViewComponent(DefaultedHtml::make('made'))->text())->toBe('made, defaulted in the test environment');
    });

    it('registers them once per real boot', function (): void {
        $this::$kernel->shutdown();
        $this::$kernel->boot();

        expect($this->renderViewComponent(DefaultedHtml::make('made'))->text())->toBe('made, defaulted in the test environment');
    });

    it('registers them once in all on a kernel that handles several requests', function (): void {
        $client = $this::getContainer()->get('test.client');
        $client->disableReboot();

        $client->request('GET', '/no-such-page');
        $client->request('GET', '/no-such-page');

        expect($this->renderViewComponent(DefaultedHtml::make('made'))->text())->toBe('made, defaulted in the test environment');
    });
});

it('resets the request layer between requests', function (): void {
    $manager = $this::getContainer()->get(ComponentManager::class);

    Html::configureUsing(fn(Html $html): Html => $html->content("{$html->getContent()} base"));
    $manager->withinRequest(fn(): mixed => Html::configureUsing(fn(Html $html): Html => $html->content("{$html->getContent()} request")));

    $this::getContainer()->get('services_resetter')->reset();

    expect($this->renderViewComponent(Html::make('made'))->text())->toBe('made base');
});

it('serves every controller its manifest names and the shared module its importmap entry names through AssetMapper as @sylament/support', function (): void {
    $workspace = dirname(__DIR__, 3) . '/packages/support/assets';
    $manifest = json_decode((string) file_get_contents("{$workspace}/package.json"), true, flags: JSON_THROW_ON_ERROR);
    $assets = $this::getContainer()->get(AssetMapperInterface::class);

    expect(array_map(
        static fn(array $controller): ?string => $assets->getAssetFromSourcePath("{$workspace}/{$controller['main']}")?->logicalPath,
        $manifest['symfony']['controllers'],
    ))->toBe([
        'core' => '@sylament/support/controllers/core_controller.js',
        'section' => '@sylament/support/controllers/section_controller.js',
        'sortable' => '@sylament/support/controllers/sortable_controller.js',
        'modal' => '@sylament/support/controllers/modal_controller.js',
        'dropdown' => '@sylament/support/controllers/dropdown_controller.js',
        'clipboard' => '@sylament/support/controllers/clipboard_controller.js',
        'theme' => '@sylament/support/controllers/theme_controller.js',
        'limited-list' => '@sylament/support/controllers/limited_list_controller.js',
    ])
        ->and($assets->getAssetFromSourcePath(str_replace('path:%PACKAGE%', $workspace, $manifest['symfony']['importmap']['@sylament/support']))?->logicalPath)->toBe('@sylament/support/utils/index.js');
});
