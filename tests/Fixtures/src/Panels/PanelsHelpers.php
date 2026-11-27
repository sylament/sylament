<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels;

use LogicException;
use Sylament\Panels\Commands\InstallCommand;
use Sylament\Panels\GlobalSearch\GlobalSearchResult;
use Sylament\Panels\GlobalSearch\GlobalSearchResults;
use Sylament\Panels\PanelRegistry;
use Sylament\Tests\Fixtures\Tables\Selectors as TablesSelectors;
use Symfony\Component\AssetMapper\AssetMapper;
use Symfony\Component\AssetMapper\AssetMapperCompiler;
use Symfony\Component\AssetMapper\AssetMapperRepository;
use Symfony\Component\AssetMapper\CompiledAssetMapperConfigReader;
use Symfony\Component\AssetMapper\Factory\MappedAssetFactory;
use Symfony\Component\AssetMapper\ImportMap\ImportMapConfigReader;
use Symfony\Component\AssetMapper\ImportMap\ImportMapManager;
use Symfony\Component\AssetMapper\ImportMap\RemotePackageDownloader;
use Symfony\Component\AssetMapper\ImportMap\RemotePackageStorage;
use Symfony\Component\AssetMapper\ImportMap\Resolver\PackageResolverInterface;
use Symfony\Component\AssetMapper\Path\PublicAssetsPathResolver;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Contracts\Translation\TranslatableInterface;

trait PanelsHelpers
{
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
     * never in the kernel's project directory, whose `importmap.php` is a committed fixture; its package resolver
     * throws, so a run that reaches for a remote package fails instead of downloading one.
     */
    protected static function installCommand(string $projectDirectory, ?RouterInterface $router = null, ?PanelRegistry $panelRegistry = null): CommandTester
    {
        $storage = new RemotePackageStorage($projectDirectory . '/assets/vendor');
        $reader = new ImportMapConfigReader($projectDirectory . '/importmap.php', $storage);
        $resolver = new class implements PackageResolverInterface {
            public function resolvePackages(array $packagesToRequire): array
            {
                throw new LogicException('The install command reached for a remote package.');
            }

            public function downloadPackages(array $importMapEntries, ?callable $progressCallback = null): array
            {
                throw new LogicException('The install command reached for a remote package.');
            }
        };
        $assetMapper = new AssetMapper(
            new AssetMapperRepository(['assets' => ''], $projectDirectory),
            new MappedAssetFactory(new PublicAssetsPathResolver(), new AssetMapperCompiler([], static fn (): never => throw new LogicException('The install command compiled an asset.')), $projectDirectory . '/assets/vendor'),
            new CompiledAssetMapperConfigReader($projectDirectory . '/public/assets'),
        );
        $container = static::getContainer();
        $router ??= $container->get('router');
        $panelRegistry ??= $container->get(PanelRegistry::class);

        if ((! $router instanceof RouterInterface) || (! $panelRegistry instanceof PanelRegistry)) {
            throw new LogicException('The kernel holds no router or no panel registry.');
        }

        return new CommandTester(new InstallCommand(
            projectDirectory: $projectDirectory,
            importMapManager: new ImportMapManager($assetMapper, $reader, new RemotePackageDownloader($storage, $reader, $resolver), $resolver),
            importMapConfigReader: $reader,
            router: $router,
            panelRegistry: $panelRegistry,
        ));
    }
}
