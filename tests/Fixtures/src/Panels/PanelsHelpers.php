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
use Stringable;
use Sylament\Panels\Checks\DiscoveryRegistrationCheck;
use Sylament\Panels\Checks\ImportmapEntrypointCheck;
use Sylament\Panels\Checks\PanelCheckContext;
use Sylament\Panels\Checks\PanelCheckRunner;
use Sylament\Panels\Checks\SpaTurboCheck;
use Sylament\Panels\Checks\StylesheetAssetCheck;
use Sylament\Panels\Checks\ThemeAssetCheck;
use Sylament\Panels\Commands\PanelInstaller;
use Sylament\Panels\DependencyInjection\Compiler\UserClassPass;
use Sylament\Panels\DependencyInjection\DiscoverableComponents;
use Sylament\Panels\GlobalSearch\GlobalSearchResult;
use Sylament\Panels\GlobalSearch\GlobalSearchResults;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Panels\PanelRegistry;
use Sylament\Panels\Resources\ResourceRegistry;
use Sylament\Panels\Routing\PanelRouteLoader;
use Sylament\Support\Checks\Check;
use Sylament\Support\Checks\CheckRunner;
use Sylament\Support\Checks\Finding;
use Sylament\Support\Checks\StimulusSetupCheck;
use Sylament\Support\Twig\Extension\ColorExtension;
use Sylament\Tests\Fixtures\Panels\Checks\PrependedAccessMap;
use Sylament\Tests\Fixtures\Support\FixtureInstalledPackageReader;
use Sylament\Tests\Fixtures\Tables\Selectors as TablesSelectors;
use Sylament\Tests\Infrastructure\WorkerDirectory;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Bundle\SecurityBundle\Security\FirewallConfig;
use Symfony\Component\AssetMapper\AssetMapperRepository;
use Symfony\Component\AssetMapper\ImportMap\ImportMapConfigReader;
use Symfony\Component\AssetMapper\ImportMap\ImportMapManager;
use Symfony\Component\AssetMapper\ImportMap\RemotePackageStorage;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\DependencyInjection\ServiceLocator;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\HttpFoundation\ChainRequestMatcher;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestMatcher\AttributesRequestMatcher;
use Symfony\Component\HttpFoundation\RequestMatcher\PathRequestMatcher;
use Symfony\Component\HttpFoundation\RequestMatcherInterface;
use Symfony\Component\Routing\Loader\ClosureLoader;
use Symfony\Component\Routing\Loader\PhpFileLoader;
use Symfony\Component\Routing\RouteCollection;
use Symfony\Component\Routing\Router;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Security\Http\AccessMap;
use Symfony\Component\Security\Http\AccessMapInterface;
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

        // A panel that switches an account page on needs the loader to hold both services, which it never calls.
        return new PanelRouteLoader($panels, $resources, $routeFileLoader, $environment, rateLimiterBuilder: static fn(): null => null, mailer: static fn(): null => null)();
    }

    /**
     * A registry of one panel of a case's own, and a router over the routes it loads, changed as their import may.
     *
     * @param Closure(Panel): Panel $configure
     * @param Closure(RouteCollection): mixed|null $import
     *
     * @return array{PanelRegistry, Router}
     */
    protected function routedPanel(Closure $configure, ?Closure $import = null): array
    {
        $resources = static::getContainer()->get(ResourceRegistry::class);

        if (! $resources instanceof ResourceRegistry) {
            throw new LogicException('The container holds no resource registry.');
        }

        $panels = new PanelRegistry([new class ($configure) extends PanelProvider {
            /**
             * @param Closure(Panel): Panel $configure
             */
            public function __construct(private readonly Closure $configure) {}

            public function panel(Panel $panel): Panel
            {
                return ($this->configure)($panel);
            }
        }]);
        $routes = $this->loadPanelRoutes($panels, $resources);
        $import?->__invoke($routes);

        return [$panels, new Router(new ClosureLoader(), static fn(): RouteCollection => $routes)];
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
     * `sylament:install` as {@see installCommand()} builds it, with the panels' half over `$panelRegistry`, the kernel's
     * when null, and every check, the panels' reading `$panelRegistry` alone: the fixture kernel's panels load
     * entrypoints the fixture project lacks.
     *
     * @param list<string>|array<string, array{type?: string, requires?: list<string>, keywords?: list<string>, psr4?: array<string, list<string>>, isDev?: bool}> $packages
     * @param ArrayObject<int, string>|null $calls
     */
    protected static function panelInstallCommand(
        string $projectDirectory,
        ?RouterInterface $router = null,
        ?PanelRegistry $panelRegistry = null,
        array $packages = [],
        ?ArrayObject $calls = null,
        ?Throwable $resolveFailure = null,
        ?Throwable $downloadFailure = null,
    ): CommandTester {
        $checkedPanelRegistry = $panelRegistry ?? new PanelRegistry([]);
        $panelRegistry ??= self::kernelPanelRegistry();

        return static::installCommand(
            $projectDirectory,
            $router,
            $packages,
            $calls,
            $resolveFailure,
            $downloadFailure,
            panelInstaller: static fn(ImportMapManager $importMapManager, ImportMapConfigReader $reader): PanelInstaller => new PanelInstaller($projectDirectory, $importMapManager, $reader, $panelRegistry),
            checkRunner: static fn(ImportMapConfigReader $reader, StimulusSetupCheck $stimulusSetupCheck, RouterInterface $router): CheckRunner => static::panelCheckRunner($projectDirectory, $packages, $checkedPanelRegistry, $router, static::kernelBundles(), stimulusSetupCheck: $stimulusSetupCheck, importMapConfigReader: $reader),
        );
    }

    /**
     * The panels' half of `sylament:install` over a project directory of the test's own, for a case that calls
     * `generatePanel()`, with `$panelRegistry`, the kernel's when null.
     */
    protected static function panelInstaller(string $projectDirectory, ?PanelRegistry $panelRegistry = null): PanelInstaller
    {
        [$importMapManager, $reader] = static::fixtureImportMap($projectDirectory);

        return new PanelInstaller($projectDirectory, $importMapManager, $reader, $panelRegistry ?? self::kernelPanelRegistry());
    }

    private static function kernelPanelRegistry(): PanelRegistry
    {
        $panelRegistry = static::getContainer()->get(PanelRegistry::class);

        if (! $panelRegistry instanceof PanelRegistry) {
            throw new LogicException('The kernel holds no panel registry.');
        }

        return $panelRegistry;
    }

    /**
     * Every check, support's and then the panels', over a project directory of the test's own, as the bundles wire them,
     * with the panels the test hands over, `$panelRegistry` defaulting to the kernel's; the other arguments are those of
     * {@see checkRunner()}, and `$checks` replaces every check.
     *
     * @param list<string>|array<string, array{type?: string, requires?: list<string>, keywords?: list<string>, psr4?: array<string, list<string>>, isDev?: bool}> $packages
     * @param array<string, string> $bundles
     * @param list<Check>|null $checks
     */
    protected static function panelCheckRunner(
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
    ): PanelCheckRunner {
        $container = static::getContainer();
        $discoverableComponents = $container->get(DiscoverableComponents::class);
        $router ??= $container->get('router');
        $panelRegistry ??= $container->get(PanelRegistry::class);
        $translator = $container->get('translator');
        $colorExtension = $container->get(ColorExtension::class);

        if ((! $discoverableComponents instanceof DiscoverableComponents) || (! $router instanceof RouterInterface) || (! $panelRegistry instanceof PanelRegistry) || (! $translator instanceof TranslatorInterface) || (! $colorExtension instanceof ColorExtension)) {
            throw new LogicException('The kernel holds no discoverable components, router, panel registry, translator or color extension.');
        }

        $installedPackages = FixtureInstalledPackageReader::of($projectDirectory, $packages);

        return new PanelCheckRunner(
            checks: $checks ?? [
                ...static::supportChecks($projectDirectory, $translator, $colorExtension, $stimulusSetupCheck),
                new DiscoveryRegistrationCheck($discoverableComponents),
                new ImportmapEntrypointCheck(),
                new SpaTurboCheck(),
                new StylesheetAssetCheck(),
                new ThemeAssetCheck(),
            ],
            projectDirectory: $projectDirectory,
            bundles: $bundles,
            environment: $environment,
            isDebug: $isDebug,
            importMapConfigReader: $importMapConfigReader ?? new ImportMapConfigReader($projectDirectory . '/importmap.php', new RemotePackageStorage($projectDirectory . '/assets/vendor')),
            assetMapperRepository: static::fixtureAssetRepository($projectDirectory, $installedPackages),
            router: $router,
            installedPackageReader: $installedPackages,
            panelRegistry: $panelRegistry,
        );
    }

    /**
     * A check's sources over a project directory of the test's own, the panels the test hands over among them, as
     * {@see panelCheckRunner()} reads them.
     *
     * @param list<string>|array<string, array{type?: string, requires?: list<string>, keywords?: list<string>, psr4?: array<string, list<string>>, isDev?: bool}> $packages
     * @param array<string, string> $bundles
     * @param list<string>|string|null $trustedHosts the `kernel.trusted_hosts` parameter
     */
    protected static function panelCheckContext(
        string $projectDirectory,
        array $packages = [],
        ?PanelRegistry $panelRegistry = null,
        ?RouterInterface $router = null,
        array $bundles = [],
        bool $isDebug = true,
        string $environment = 'dev',
        array|string|null $trustedHosts = [],
        bool $hasLockFactory = false,
    ): PanelCheckContext {
        $container = static::getContainer();
        $router ??= $container->get('router');
        $panelRegistry ??= $container->get(PanelRegistry::class);

        if ((! $router instanceof RouterInterface) || (! $panelRegistry instanceof PanelRegistry)) {
            throw new LogicException('The kernel holds no router or no panel registry.');
        }

        $installedPackages = FixtureInstalledPackageReader::of($projectDirectory, $packages);

        return new PanelCheckContext(
            projectDirectory: $projectDirectory,
            bundles: $bundles,
            environment: $environment,
            isDebug: $isDebug,
            importMapConfigReader: new ImportMapConfigReader($projectDirectory . '/importmap.php', new RemotePackageStorage($projectDirectory . '/assets/vendor')),
            assetMapperRepository: static::fixtureAssetRepository($projectDirectory, $installedPackages),
            router: $router,
            installedPackageReader: $installedPackages,
            panelRegistry: $panelRegistry,
            trustedHosts: $trustedHosts,
            hasLockFactory: $hasLockFactory,
        );
    }

    /**
     * What one check that reads the panels finds over a project directory of the test's own, in the order it yields; it
     * reads no panel unless the test hands over a registry.
     *
     * @param list<string>|array<string, array{type?: string, requires?: list<string>, keywords?: list<string>, psr4?: array<string, list<string>>, isDev?: bool}> $packages
     * @param array<string, string> $bundles
     * @param list<string>|string|null $trustedHosts
     *
     * @return list<Finding>
     */
    protected static function panelFindings(
        Check $check,
        string $projectDirectory,
        array $packages = [],
        ?PanelRegistry $panelRegistry = null,
        ?RouterInterface $router = null,
        array $bundles = [],
        bool $isDebug = true,
        string $environment = 'dev',
        array|string|null $trustedHosts = [],
        bool $hasLockFactory = false,
    ): array {
        return array_values([...$check->check(static::panelCheckContext($projectDirectory, $packages, $panelRegistry ?? new PanelRegistry([]), $router, $bundles, $isDebug, $environment, $trustedHosts, $hasLockFactory))]);
    }

    /**
     * The sources of a security check as the panels' runner wires them in the kernel under test: its router, its firewalls
     * and its `access_control`, over the panels the test hands over, the kernel's when null.
     *
     * @param array<string, string>|null       $bundles     the `kernel.bundles` parameter, the kernel's when null
     * @param list<AccessMapInterface>         $rules       rules tried before the kernel's own, through a {@see PrependedAccessMap}
     * @param array<string, class-string>|null $userClasses each entity provider's service id and its class, the kernel's when null
     * @param Security|null                    $security    the firewalls, the kernel's when null
     */
    protected static function securityCheckContext(
        ?PanelRegistry $panelRegistry = null,
        bool $withSecurity = true,
        ?array $bundles = null,
        array $rules = [],
        ?RouterInterface $router = null,
        ?array $userClasses = null,
        ?Security $security = null,
    ): PanelCheckContext {
        $container = static::getContainer();
        $project = WorkerDirectory::path() . '/storage/security-checks';
        $router ??= $container->get('router');
        $panelRegistry ??= $container->get(PanelRegistry::class);

        if ((! $router instanceof RouterInterface) || (! $panelRegistry instanceof PanelRegistry)) {
            throw new LogicException('The kernel holds no router or no panel registry.');
        }

        $security ??= $container->get('security.helper');
        $userClasses ??= $container->getParameter(UserClassPass::PARAMETER);
        $accessMap = $container->get('security.access_map');

        /** @var array<string, class-string> $userClasses */
        return new PanelCheckContext(
            projectDirectory: $project,
            bundles: $bundles ?? static::kernelBundles(),
            environment: 'test',
            isDebug: true,
            importMapConfigReader: new ImportMapConfigReader($project . '/importmap.php', new RemotePackageStorage($project . '/assets/vendor')),
            assetMapperRepository: new AssetMapperRepository([], $project),
            router: $router,
            installedPackageReader: FixtureInstalledPackageReader::of($project, []),
            panelRegistry: $panelRegistry,
            security: ($withSecurity && $security instanceof Security) ? $security : null,
            accessMap: ($withSecurity && $accessMap instanceof AccessMapInterface) ? new PrependedAccessMap($rules, $accessMap) : null,
            userClasses: $userClasses,
        );
    }

    /**
     * What one security check finds over {@see securityCheckContext()}, in the order it yields.
     *
     * @param list<AccessMapInterface>         $rules
     * @param array<string, class-string>|null $userClasses
     *
     * @return list<Finding>
     */
    protected static function securityFindings(
        Check $check,
        ?PanelRegistry $panelRegistry = null,
        bool $withSecurity = true,
        array $rules = [],
        ?RouterInterface $router = null,
        ?array $userClasses = null,
        ?Security $security = null,
    ): array {
        return array_values([...$check->check(static::securityCheckContext($panelRegistry, $withSecurity, rules: $rules, router: $router, userClasses: $userClasses, security: $security))]);
    }

    /**
     * The firewalls of a kernel none of which matches any request, which the fixture kernel's `main` leaves no path to.
     */
    protected static function securityWithoutFirewall(): Security
    {
        $map = new class {
            public function getFirewallConfig(Request $request): null
            {
                return null;
            }
        };

        return new Security(new ServiceLocator(['security.firewall.map' => static fn(): object => $map]));
    }

    /**
     * The fixture kernel's firewalls behind one more, which answers every path its pattern matches before they do.
     */
    protected static function securityBehindFirewall(string $name, string $pattern, bool $isSecurityEnabled, ?string $context = null): Security
    {
        $security = static::getContainer()->get('security.helper');

        if (! $security instanceof Security) {
            throw new LogicException('The kernel holds no security helper.');
        }

        $map = new readonly class ($security, new FirewallConfig($name, 'security.user_checker', securityEnabled: $isSecurityEnabled, context: $context), new PathRequestMatcher($pattern)) {
            public function __construct(
                private Security $security,
                private FirewallConfig $firewall,
                private PathRequestMatcher $matcher,
            ) {}

            public function getFirewallConfig(Request $request): ?FirewallConfig
            {
                return $this->matcher->matches($request) ? $this->firewall : $this->security->getFirewallConfig($request);
            }
        };

        return new Security(new ServiceLocator(['security.firewall.map' => static fn(): object => $map]));
    }

    /**
     * An `access_control` rule on a path, built as SecurityBundle builds a `path` rule.
     */
    protected static function pathAccessRule(string $pattern, string $attribute): AccessMapInterface
    {
        return static::accessRule($attribute, new PathRequestMatcher($pattern));
    }

    /**
     * An `access_control` rule on a route name, built as SecurityBundle builds a `route` rule: a pattern on the request's
     * `_route` attribute.
     */
    protected static function routeAccessRule(string $pattern, string $attribute): AccessMapInterface
    {
        return static::accessRule($attribute, new AttributesRequestMatcher(['_route' => $pattern]));
    }

    /**
     * An `access_control` rule whose matchers all have to match, as SecurityBundle's `ChainRequestMatcher` holds the keys
     * of one rule (`path` with `methods`, `ips`, `route`); an attribute that is a `Stringable` stands in for an `allow_if`
     * expression.
     */
    protected static function accessRule(string|Stringable $attribute, RequestMatcherInterface ...$matchers): AccessMapInterface
    {
        $map = new AccessMap();
        $map->add(count($matchers) === 1 ? $matchers[0] : new ChainRequestMatcher($matchers), [$attribute]);

        return $map;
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
}
