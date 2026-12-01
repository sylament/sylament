<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels;

use ArrayObject;
use Closure;
use DOMElement;
use LogicException;
use Sylament\Panels\Commands\InstallCommand;
use Sylament\Panels\Commands\InstalledPackageReader;
use Sylament\Panels\GlobalSearch\GlobalSearchResult;
use Sylament\Panels\GlobalSearch\GlobalSearchResults;
use Sylament\Panels\PanelRegistry;
use Sylament\Panels\Resources\ResourceRegistry;
use Sylament\Panels\Routing\PanelRouteLoader;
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
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\Routing\Loader\PhpFileLoader;
use Symfony\Component\Routing\RouteCollection;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Contracts\Translation\TranslatableInterface;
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

            foreach (['data-controller' => static fn (string $token): bool => $token !== 'live', 'data-action' => static fn (string $token): bool => !str_contains($token, '->live#') && !str_starts_with($token, 'live#')] as $name => $keep) {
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
            $categories[$group->filter(Selectors::GLOBAL_SEARCH_RESULT_GROUP_HEADING)->text()] = $group->filter(Selectors::GLOBAL_SEARCH_RESULT_HEADING)->each(fn (Crawler $heading): string => $heading->text());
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
        return array_values(array_map(static fn (GlobalSearchResult $result): string => $result->title instanceof TranslatableInterface ? throw new LogicException('A message title is translated by the search component, so a title read here is a string or a Markup.') : (string) $result->title, $results));
    }

    /**
     * The URLs of a provider's results, each category's in order, keyed by the category's name.
     *
     * @return array<string, list<string>>
     */
    protected static function globalSearchUrls(GlobalSearchResults $results): array
    {
        return array_map(static fn (array $category): array => array_values(array_map(static fn (GlobalSearchResult $result): string => $result->url, $category)), $results->getCategories());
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
     * @param list<string>               $packages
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
     * @param list<string>               $packages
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
            ) {
            }

            public function resolvePackages(array $packagesToRequire): array
            {
                ($this->record)('resolve ' . implode(' ', array_map(static fn (PackageRequireOptions $options): string => "{$options->importName}@{$options->versionConstraint}", $packagesToRequire)));

                if ($this->resolveFailure instanceof Throwable) {
                    throw $this->resolveFailure;
                }

                return array_values(array_map(static fn (PackageRequireOptions $options): ResolvedImportMapPackage => new ResolvedImportMapPackage($options, (string) preg_replace('/^[\^~]/', '', (string) $options->versionConstraint), ImportMapType::JS), $packagesToRequire));
            }

            public function downloadPackages(array $importMapEntries, ?callable $progressCallback = null): array
            {
                ($this->record)('download ' . implode(' ', array_keys($importMapEntries)));

                if ($this->downloadFailure instanceof Throwable) {
                    throw $this->downloadFailure;
                }

                return array_map(static fn (ImportMapEntry $entry): array => ['content' => "export default '{$entry->importName}@{$entry->version}';\n", 'dependencies' => [], 'extraFiles' => []], $importMapEntries);
            }
        };
        $mappedDirectories = ['assets' => ''];

        foreach ($packages as $package) {
            if (is_dir("{$projectDirectory}/vendor/{$package}/assets/dist")) {
                $mappedDirectories["vendor/{$package}/assets/dist"] = "@{$package}";
            }
        }

        $assetMapper = new AssetMapper(
            new AssetMapperRepository($mappedDirectories, $projectDirectory),
            new MappedAssetFactory(new PublicAssetsPathResolver(), new AssetMapperCompiler([], static fn (): never => throw new LogicException('The install command compiled an asset.')), $projectDirectory . '/assets/vendor'),
            new CompiledAssetMapperConfigReader($projectDirectory . '/public/assets'),
        );
        $container = static::getContainer();
        $router ??= $container->get('router');
        $panelRegistry ??= $container->get(PanelRegistry::class);

        if ((! $router instanceof RouterInterface) || (! $panelRegistry instanceof PanelRegistry)) {
            throw new LogicException('The kernel holds no router or no panel registry.');
        }

        return new InstallCommand(
            projectDirectory: $projectDirectory,
            importMapManager: new ImportMapManager($assetMapper, $reader, new RemotePackageDownloader($storage, $reader, $resolver), $resolver),
            importMapConfigReader: $reader,
            router: $router,
            panelRegistry: $panelRegistry,
            installedPackageReader: new class ($projectDirectory, ...$packages) extends InstalledPackageReader {
                /**
                 * @var list<string>
                 */
                private readonly array $packages;

                public function __construct(
                    private readonly string $projectDirectory,
                    string ...$packages,
                ) {
                    $this->packages = array_values($packages);
                }

                public function getInstalledPackages(): array
                {
                    return $this->packages;
                }

                public function getInstallPath(string $packageName): ?string
                {
                    return in_array($packageName, $this->packages, true) ? "{$this->projectDirectory}/vendor/{$packageName}" : null;
                }
            },
        );
    }
}
