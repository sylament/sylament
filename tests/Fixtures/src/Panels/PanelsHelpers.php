<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels;

use ArrayObject;
use Closure;
use Doctrine\DBAL\DriverManager;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\ORMSetup;
use Doctrine\Persistence\AbstractManagerRegistry;
use Doctrine\Persistence\ManagerRegistry;
use DOMElement;
use LogicException;
use Sylament\Panels\Checks\BundleRegistrationCheck;
use Sylament\Panels\Checks\CatalogueFormatCheck;
use Sylament\Panels\Checks\Check;
use Sylament\Panels\Checks\CheckContext;
use Sylament\Panels\Checks\CheckRunner;
use Sylament\Panels\Checks\ControllerRegistrationCheck;
use Sylament\Panels\Checks\DiscoveryRegistrationCheck;
use Sylament\Panels\Checks\Finding;
use Sylament\Panels\Checks\ImportmapEntrypointCheck;
use Sylament\Panels\Checks\LiveComponentImportmapCheck;
use Sylament\Panels\Checks\LiveComponentRouteCheck;
use Sylament\Panels\Checks\MakerBundleCheck;
use Sylament\Panels\Checks\PackageImportCheck;
use Sylament\Panels\Checks\SpaTurboCheck;
use Sylament\Panels\Checks\StimulusSetupCheck;
use Sylament\Panels\Checks\StylesheetAssetCheck;
use Sylament\Panels\Checks\SymfonyUxKeywordCheck;
use Sylament\Panels\Checks\ThemeAssetCheck;
use Sylament\Panels\Checks\TranslatorCheck;
use Sylament\Panels\Commands\InstallCommand;
use Sylament\Panels\DependencyInjection\DiscoverableComponents;
use Sylament\Panels\GlobalSearch\GlobalSearchResult;
use Sylament\Panels\GlobalSearch\GlobalSearchResults;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Panels\PanelRegistry;
use Sylament\Panels\Resources\ResourceRegistry;
use Sylament\Panels\Routing\PanelRouteLoader;
use Sylament\Support\Twig\Extension\ColorExtension;
use Sylament\Tests\Fixtures\Tables\Selectors as TablesSelectors;
use Symfony\Component\AssetMapper\AssetMapper;
use Symfony\Component\AssetMapper\AssetMapperCompiler;
use Symfony\Component\AssetMapper\AssetMapperRepository;
use Symfony\Component\AssetMapper\CompiledAssetMapperConfigReader;
use Symfony\Component\AssetMapper\Factory\MappedAssetFactory;
use Symfony\Component\AssetMapper\ImportMap\ImportMapConfigReader;
use Symfony\Component\AssetMapper\ImportMap\ImportMapEntry;
use Symfony\Component\AssetMapper\ImportMap\ImportMapManager;
use Symfony\Component\AssetMapper\ImportMap\ImportMapType;
use Symfony\Component\AssetMapper\ImportMap\PackageRequireOptions;
use Symfony\Component\AssetMapper\ImportMap\RemotePackageDownloader;
use Symfony\Component\AssetMapper\ImportMap\RemotePackageStorage;
use Symfony\Component\AssetMapper\ImportMap\Resolver\PackageResolverInterface;
use Symfony\Component\AssetMapper\ImportMap\Resolver\ResolvedImportMapPackage;
use Symfony\Component\AssetMapper\Path\PublicAssetsPathResolver;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBag;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Routing\Loader\PhpFileLoader;
use Symfony\Component\Routing\RouteCollection;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Contracts\Translation\TranslatableInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Throwable;

trait PanelsHelpers
{
    /**
     * The routes the panel route loader builds for panels a test builds by hand, with the container's route file loader
     * and environment, as the router's own loader has them.
     */
    protected function loadPanelRoutes(PanelRegistry $panels, ResourceRegistry $resources): RouteCollection
    {
        $routeFileLoader = static::getContainer()->get('routing.loader.php');
        $environment = static::getContainer()->getParameter('kernel.environment');

        if (! $routeFileLoader instanceof PhpFileLoader || ! is_string($environment)) {
            throw new LogicException('The container holds no routing PHP file loader or no kernel environment.');
        }

        return new PanelRouteLoader($panels, $resources, $routeFileLoader, $environment)();
    }

    /**
     * The props a live page rendered, decoded from its own root's `data-live-props-value`, in a
     * visited document or the page's own render alike: never another live root's on the page,
     * such as the topbar's global search, which a document renders first.
     *
     * @return array<string, mixed>
     */
    protected static function renderedLiveProps(Crawler $page): array
    {
        $root = $page->filter(Selectors::PAGE . TablesSelectors::LIVE_PROPS . ', ' . Selectors::SIMPLE_PAGE . TablesSelectors::LIVE_PROPS);

        if ($root->count() === 0) {
            throw new LogicException('The markup holds no live page root.');
        }

        /** @var array<string, mixed> $props */
        $props = static::liveProps($root);

        return $props;
    }

    /**
     * The element's markup with every attribute a live root adds taken off it and off every live root inside it: the
     * `data-live-*` values, the `live` controller, the actions it routes to the live controller and the id it mints.
     */
    protected static function withoutLiveAttributes(Crawler $element): string
    {
        $node = $element->getNode(0)?->cloneNode(true);

        if (!$node instanceof DOMElement) {
            throw new LogicException('The crawler holds no element.');
        }

        $elements = [$node, ...iterator_to_array($node->getElementsByTagName('*'), preserve_keys: false)];

        foreach ($elements as $descendant) {
            foreach (iterator_to_array($descendant->attributes, preserve_keys: false) as $attribute) {
                if (str_starts_with($attribute->name, 'data-live-')) {
                    $descendant->removeAttribute($attribute->name);
                }
            }

            if (str_starts_with($descendant->getAttribute('id'), 'live-')) {
                $descendant->removeAttribute('id');
            }

            foreach (['data-controller' => static fn(string $token): bool => $token !== 'live', 'data-action' => static fn(string $token): bool => !str_contains($token, '->live#') && !str_starts_with($token, 'live#')] as $name => $keep) {
                if (!$descendant->hasAttribute($name)) {
                    continue;
                }

                $tokens = array_filter(preg_split('/\s+/', $descendant->getAttribute($name), flags: PREG_SPLIT_NO_EMPTY) ?: [], $keep);

                if ($tokens === []) {
                    $descendant->removeAttribute($name);
                } else {
                    $descendant->setAttribute($name, implode(' ', $tokens));
                }
            }
        }

        return (string) $node->ownerDocument?->saveHTML($node);
    }

    /**
     * The three values the unsaved-changes guard hands its controller (`savedHash`, `dataModel`, `guardActions`), read off
     * the one guard a page rendered, or null when it rendered none.
     *
     * @return array{savedHash: ?string, dataModel: ?string, guardActions: ?string}|null
     */
    protected static function unsavedChangesGuard(Crawler $page): ?array
    {
        $guard = $page->filter(Selectors::UNSAVED_CHANGES_GUARD);

        if ($guard->count() > 1) {
            throw new LogicException('The markup holds more than one unsaved-changes guard.');
        }

        if ($guard->count() === 0) {
            return null;
        }

        return [
            'savedHash' => $guard->attr('data-sylament--panels--unsaved-changes-saved-hash-value'),
            'dataModel' => $guard->attr('data-sylament--panels--unsaved-changes-data-model-value'),
            'guardActions' => $guard->attr('data-sylament--panels--unsaved-changes-guard-actions-value'),
        ];
    }

    /**
     * The categories a global search rendered, in order, each heading keyed to the titles of its results in order.
     *
     * @return array<string, list<string>>
     */
    protected static function globalSearchCategories(Crawler $search): array
    {
        $categories = [];

        foreach ($search->filter(Selectors::GLOBAL_SEARCH_RESULT_GROUP) as $group) {
            $group = new Crawler($group);
            $categories[$group->filter(Selectors::GLOBAL_SEARCH_RESULT_GROUP_HEADING)->text()] = $group->filter(Selectors::GLOBAL_SEARCH_RESULT_HEADING)->each(fn(Crawler $heading): string => $heading->text());
        }

        return $categories;
    }

    /**
     * The titles of global search results, in order, a marked-up title as its markup.
     *
     * @param array<GlobalSearchResult> $results
     *
     * @return list<string>
     */
    protected static function globalSearchTitles(array $results): array
    {
        return array_values(array_map(static fn(GlobalSearchResult $result): string => $result->title instanceof TranslatableInterface ? throw new LogicException('A message title is translated by the search component, so a title read here is a string or a Markup.') : (string) $result->title, $results));
    }

    /**
     * The URLs of a provider's results, each category's in order, keyed by the category's name.
     *
     * @return array<string, list<string>>
     */
    protected static function globalSearchUrls(GlobalSearchResults $results): array
    {
        return array_map(static fn(array $category): array => array_values(array_map(static fn(GlobalSearchResult $result): string => $result->url, $category)), $results->getCategories());
    }

    /**
     * `sylament:install` over a project directory of the test's own, its import map read, written and mapped there,
     * never in the kernel's project directory, whose `importmap.php` is a committed fixture.
     *
     * The installed packages are `$packages`, each at `vendor/<name>` under the project, where the test writes its
     * `assets/package.json`; each one's `assets/dist` is mapped as `@<name>`, as its bundle maps it.
     * The package resolver never reaches the network: it answers each versioned name with its range's floor and an
     * empty module, appends one line per resolution (`resolve name@range …`) and per download (`download name …`) to
     * `$calls`, and throws `$resolveFailure` or `$downloadFailure` in place of the call they name.
     *
     * @param list<string>|array<string, array{type?: string, requires?: list<string>, keywords?: list<string>, psr4?: array<string, list<string>>, isDev?: bool}> $packages
     * @param ArrayObject<int, string>|null $calls
     */
    protected static function installCommand(
        string $projectDirectory,
        ?RouterInterface $router = null,
        ?PanelRegistry $panelRegistry = null,
        array $packages = [],
        ?ArrayObject $calls = null,
        ?Throwable $resolveFailure = null,
        ?Throwable $downloadFailure = null,
    ): CommandTester {
        return new CommandTester(static::installCommandObject($projectDirectory, $router, $panelRegistry, $packages, $calls, $resolveFailure, $downloadFailure));
    }

    /**
     * The command {@see installCommand()} tests, for a case that calls one of its methods.
     *
     * @param list<string>|array<string, array{type?: string, requires?: list<string>, keywords?: list<string>, psr4?: array<string, list<string>>, isDev?: bool}> $packages
     * @param ArrayObject<int, string>|null $calls
     */
    protected static function installCommandObject(
        string $projectDirectory,
        ?RouterInterface $router = null,
        ?PanelRegistry $panelRegistry = null,
        array $packages = [],
        ?ArrayObject $calls = null,
        ?Throwable $resolveFailure = null,
        ?Throwable $downloadFailure = null,
    ): InstallCommand {
        $storage = new RemotePackageStorage($projectDirectory . '/assets/vendor');
        $reader = new ImportMapConfigReader($projectDirectory . '/importmap.php', $storage);
        $calls ??= new ArrayObject();
        $record = static function (string $call) use ($calls): void {
            $calls->append($call);
        };
        $resolver = new readonly class ($record, $resolveFailure, $downloadFailure) implements PackageResolverInterface {
            public function __construct(
                private Closure $record,
                private ?Throwable $resolveFailure,
                private ?Throwable $downloadFailure,
            ) {}

            public function resolvePackages(array $packagesToRequire): array
            {
                ($this->record)('resolve ' . implode(' ', array_map(static fn(PackageRequireOptions $options): string => "{$options->importName}@{$options->versionConstraint}", $packagesToRequire)));

                if ($this->resolveFailure instanceof Throwable) {
                    throw $this->resolveFailure;
                }

                return array_values(array_map(static fn(PackageRequireOptions $options): ResolvedImportMapPackage => new ResolvedImportMapPackage($options, (string) preg_replace('/^[\^~]/', '', (string) $options->versionConstraint), ImportMapType::JS), $packagesToRequire));
            }

            public function downloadPackages(array $importMapEntries, ?callable $progressCallback = null): array
            {
                ($this->record)('download ' . implode(' ', array_keys($importMapEntries)));

                if ($this->downloadFailure instanceof Throwable) {
                    throw $this->downloadFailure;
                }

                return array_map(static fn(ImportMapEntry $entry): array => ['content' => "export default '{$entry->importName}@{$entry->version}';\n", 'dependencies' => [], 'extraFiles' => []], $importMapEntries);
            }
        };
        $installedPackages = FixtureInstalledPackageReader::of($projectDirectory, $packages);
        $repository = static::fixtureAssetRepository($projectDirectory, $installedPackages);
        $assetMapper = new AssetMapper(
            $repository,
            new MappedAssetFactory(new PublicAssetsPathResolver(), new AssetMapperCompiler([], static fn(): never => throw new LogicException('The install command compiled an asset.')), $projectDirectory . '/assets/vendor'),
            new CompiledAssetMapperConfigReader($projectDirectory . '/public/assets'),
        );
        $container = static::getContainer();
        $router ??= $container->get('router');
        // The fixture kernel's panels load entrypoints the fixture project lacks, so the checks read only the panels a test hands over.
        $checkedPanelRegistry = $panelRegistry ?? new PanelRegistry([]);
        $panelRegistry ??= $container->get(PanelRegistry::class);

        if ((! $router instanceof RouterInterface) || (! $panelRegistry instanceof PanelRegistry)) {
            throw new LogicException('The kernel holds no router or no panel registry.');
        }

        $stimulusSetupCheck = new StimulusSetupCheck();

        return new InstallCommand(
            projectDirectory: $projectDirectory,
            importMapManager: new ImportMapManager($assetMapper, $reader, new RemotePackageDownloader($storage, $reader, $resolver), $resolver),
            importMapConfigReader: $reader,
            panelRegistry: $panelRegistry,
            installedPackageReader: $installedPackages,
            checkRunner: static::checkRunner($projectDirectory, $packages, $checkedPanelRegistry, $router, static::kernelBundles(), stimulusSetupCheck: $stimulusSetupCheck, importMapConfigReader: $reader),
            stimulusSetupCheck: $stimulusSetupCheck,
        );
    }

    /**
     * Every check over a project directory of the test's own, as the bundle wires them, with the installed packages,
     * panels, router and kernel bundles the test hands over; `$panelRegistry` and `$router` default to the kernel's, and
     * `$importMapConfigReader` to a reader of the project's `importmap.php`, which the command under test passes to share its cache;
     * `$checks` replaces the fifteen.
     *
     * @param list<string>|array<string, array{type?: string, requires?: list<string>, keywords?: list<string>, psr4?: array<string, list<string>>, isDev?: bool}> $packages
     * @param array<string, string> $bundles
     * @param list<Check>|null $checks
     */
    protected static function checkRunner(
        string $projectDirectory,
        array $packages = [],
        ?PanelRegistry $panelRegistry = null,
        ?RouterInterface $router = null,
        array $bundles = [],
        bool $isDebug = true,
        string $environment = 'dev',
        ?StimulusSetupCheck $stimulusSetupCheck = null,
        ?ImportMapConfigReader $importMapConfigReader = null,
        ?array $checks = null,
    ): CheckRunner {
        $container = static::getContainer();
        $discoverableComponents = $container->get(DiscoverableComponents::class);
        $router ??= $container->get('router');
        $panelRegistry ??= $container->get(PanelRegistry::class);

        $translator = $container->get('translator');
        $colorExtension = $container->get(ColorExtension::class);

        if ((! $discoverableComponents instanceof DiscoverableComponents) || (! $router instanceof RouterInterface) || (! $panelRegistry instanceof PanelRegistry) || (! $translator instanceof TranslatorInterface) || (! $colorExtension instanceof ColorExtension)) {
            throw new LogicException('The kernel holds no discoverable components, router, panel registry or translator.');
        }

        $installedPackages = FixtureInstalledPackageReader::of($projectDirectory, $packages);

        return new CheckRunner(
            checks: $checks ?? [
                new BundleRegistrationCheck(),
                new CatalogueFormatCheck(new ParameterBag(['translator.default_path' => "{$projectDirectory}/translations"])),
                new ControllerRegistrationCheck(),
                new DiscoveryRegistrationCheck($discoverableComponents),
                new ImportmapEntrypointCheck(),
                new LiveComponentImportmapCheck(),
                new LiveComponentRouteCheck(),
                new MakerBundleCheck(),
                new PackageImportCheck(),
                new SpaTurboCheck(),
                $stimulusSetupCheck ?? new StimulusSetupCheck(),
                new SymfonyUxKeywordCheck(),
                new StylesheetAssetCheck($colorExtension),
                new ThemeAssetCheck(),
                new TranslatorCheck($translator),
            ],
            projectDirectory: $projectDirectory,
            bundles: $bundles,
            environment: $environment,
            isDebug: $isDebug,
            panelRegistry: $panelRegistry,
            importMapConfigReader: $importMapConfigReader ?? new ImportMapConfigReader($projectDirectory . '/importmap.php', new RemotePackageStorage($projectDirectory . '/assets/vendor')),
            assetMapperRepository: static::fixtureAssetRepository($projectDirectory, $installedPackages),
            router: $router,
            installedPackageReader: $installedPackages,
        );
    }

    /**
     * A check's sources over a project directory of the test's own, as {@see checkRunner()} reads them.
     *
     * @param list<string>|array<string, array{type?: string, requires?: list<string>, keywords?: list<string>, psr4?: array<string, list<string>>, isDev?: bool}> $packages
     * @param array<string, string> $bundles
     */
    protected static function checkContext(
        string $projectDirectory,
        array $packages = [],
        ?PanelRegistry $panelRegistry = null,
        ?RouterInterface $router = null,
        array $bundles = [],
        bool $isDebug = true,
        string $environment = 'dev',
    ): CheckContext {
        $container = static::getContainer();
        $router ??= $container->get('router');
        $panelRegistry ??= $container->get(PanelRegistry::class);

        if ((! $router instanceof RouterInterface) || (! $panelRegistry instanceof PanelRegistry)) {
            throw new LogicException('The kernel holds no router or no panel registry.');
        }

        $installedPackages = FixtureInstalledPackageReader::of($projectDirectory, $packages);

        return new CheckContext(
            projectDirectory: $projectDirectory,
            bundles: $bundles,
            environment: $environment,
            isDebug: $isDebug,
            panelRegistry: $panelRegistry,
            importMapConfigReader: new ImportMapConfigReader($projectDirectory . '/importmap.php', new RemotePackageStorage($projectDirectory . '/assets/vendor')),
            assetMapperRepository: static::fixtureAssetRepository($projectDirectory, $installedPackages),
            router: $router,
            installedPackageReader: $installedPackages,
        );
    }

    /**
     * What one check finds over a project directory of the test's own, in the order it yields; it reads no panel unless the test hands over a registry.
     *
     * @param list<string>|array<string, array{type?: string, requires?: list<string>, keywords?: list<string>, psr4?: array<string, list<string>>, isDev?: bool}> $packages
     * @param array<string, string> $bundles
     *
     * @return list<Finding>
     */
    protected static function findings(
        Check $check,
        string $projectDirectory,
        array $packages = [],
        ?PanelRegistry $panelRegistry = null,
        ?RouterInterface $router = null,
        array $bundles = [],
        bool $isDebug = true,
        string $environment = 'dev',
    ): array {
        return array_values([...$check->check(static::checkContext($projectDirectory, $packages, $panelRegistry ?? new PanelRegistry([]), $router, $bundles, $isDebug, $environment))]);
    }

    /**
     * A project directory of the test's own that no check finds anything in: the Stimulus setup, the `sylament` entrypoint
     * and its file, and an empty `controllers.json`.
     */
    protected static function writeCheckProject(string $projectDirectory): void
    {
        static::dumpProjectFiles($projectDirectory, [
            'importmap.php' => "<?php\n\nreturn [\n    'app' => ['path' => './assets/app.js', 'entrypoint' => true],\n    'sylament' => ['path' => './assets/sylament.js', 'entrypoint' => true],\n    '@symfony/stimulus-bundle' => ['path' => './vendor/symfony/stimulus-bundle/assets/dist/loader.js'],\n];\n",
            'assets/app.js' => "import './stimulus_bootstrap.js';\n",
            'assets/sylament.js' => "import './stimulus_bootstrap.js';\n",
            'assets/stimulus_bootstrap.js' => "import { startStimulusApp } from '@symfony/stimulus-bundle';\n\nstartStimulusApp();\n",
            'assets/controllers.json' => "{\n    \"controllers\": {},\n    \"entrypoints\": []\n}\n",
        ]);
    }

    /**
     * @param array<string, string> $files each path relative to the directory => its contents
     */
    protected static function dumpProjectFiles(string $projectDirectory, array $files): void
    {
        $filesystem = new Filesystem();

        foreach ($files as $path => $contents) {
            $filesystem->dumpFile("{$projectDirectory}/{$path}", $contents);
        }
    }

    /**
     * The panels registered by providers that hand back each panel as it is, so a test builds a panel of its own class.
     */
    protected static function panelRegistryOf(Panel ...$panels): PanelRegistry
    {
        return new PanelRegistry(array_map(static fn(Panel $built): PanelProvider => new class ($built) extends PanelProvider {
            public function __construct(private readonly Panel $built) {}

            public function panel(Panel $panel): Panel
            {
                return $this->built;
            }
        }, $panels));
    }

    /**
     * Maps `App\Entity\` to the docs blog's entities (`docs/public/fixtures/Entity`), which no kernel of the root suite
     * maps, and answers a registry whose one manager maps them, so a maker built by hand over it writes for the blog
     * what it writes in an application whose entities they are; its connection never opens, since a maker reads only
     * the mapping.
     */
    protected function mapDocsBlogEntities(): ManagerRegistry
    {
        $entities = dirname(__DIR__, 4) . '/docs/public/fixtures/Entity';
        $this->mapMakerNamespace('App\\Entity\\', $entities);

        $configuration = ORMSetup::createAttributeMetadataConfig([$entities], isDevMode: true);
        $configuration->enableNativeLazyObjects(true);

        $manager = new EntityManager(DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]), $configuration);

        return new class ($manager) extends AbstractManagerRegistry {
            public function __construct(private readonly EntityManager $manager)
            {
                parent::__construct('docs_blog', ['default' => 'connection'], ['default' => 'manager'], 'default', 'default');
            }

            protected function getService(string $name): object
            {
                return ($name === 'connection') ? $this->manager->getConnection() : $this->manager;
            }

            protected function resetService(string $name): void {}
        };
    }

    /**
     * The `kernel.bundles` parameter, each bundle's name => its class.
     *
     * @return array<string, string>
     */
    protected static function kernelBundles(): array
    {
        $parameter = static::getContainer()->getParameter('kernel.bundles');
        $bundles = [];

        foreach (is_array($parameter) ? $parameter : [] as $name => $class) {
            if (is_string($name) && is_string($class)) {
                $bundles[$name] = $class;
            }
        }

        return $bundles;
    }

    /**
     * The asset mapper's repository over a project directory of the test's own: its `assets/`, and each installed package's `assets/dist` mapped as `@<name>`, as its bundle maps it.
     */
    protected static function fixtureAssetRepository(string $projectDirectory, FixtureInstalledPackageReader $installedPackages): AssetMapperRepository
    {
        $mappedDirectories = ['assets' => ''];

        foreach ($installedPackages->getInstalledPackages() as $package) {
            if (is_dir("{$projectDirectory}/vendor/{$package}/assets/dist")) {
                $mappedDirectories["vendor/{$package}/assets/dist"] = "@{$package}";
            }
        }

        return new AssetMapperRepository($mappedDirectories, $projectDirectory);
    }
}
