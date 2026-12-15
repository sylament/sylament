<?php

declare(strict_types=1);

use Sylament\Panels\Navigation\NavigationItem;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelRegistry;
use Sylament\Tests\Infrastructure\Website\DocsKernel;
use Sylament\Tests\Infrastructure\WorkerDirectory;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouterInterface;

beforeEach(function (): void {
    $resource = static fn(string $class): string => "<?php\n\nuse App\\Entity\\Tag;\nuse Sylament\\Panels\\Resources\\Pages\\ListRecords;\nuse Sylament\\Panels\\Resources\\Resource;\nuse Symfony\\UX\\LiveComponent\\Attribute\\AsLiveComponent;\n\nfinal class {$class} extends Resource\n{\n    protected static ?string \$recordClass = Tag::class;\n\n    protected static ?string \$slug = 'tags';\n\n    public function getPages(): array\n    {\n        return ['index' => List{$class}::route('/')];\n    }\n}\n\n#[AsLiveComponent]\nfinal class List{$class} extends ListRecords\n{\n    protected static string \$resource = {$class}::class;\n}\n\nreturn {$class}::class;\n";

    DocsKernel::useSource(WorkerDirectory::path() . '/website/docs-panel-provider', [
        'panels/pages.md' => "---\ntitle: Pages\ndescription: A page.\n---\n\n<Example name=\"panels/pages/notes\" />\n\n<Example name=\"panels/pages/nesting\" />\n\n<Example name=\"panels/pages/tags\" page=\"index\" />\n\n<Example name=\"panels/pages/inline-tags\" />\n",
        'panels/pages/notes.php' => (string) file_get_contents(dirname(__DIR__, 3) . '/docs/public/panels/pages/notes.php'),
        'panels/pages/nesting.php' => "<?php\n\nuse Sylament\\Panels\\Pages\\Page;\nuse Symfony\\UX\\LiveComponent\\Attribute\\AsLiveComponent;\n\n#[AsLiveComponent]\nfinal class DocsPanelProviderTestParent extends Page\n{\n    protected static ?string \$slug = 'parent';\n}\n\n#[AsLiveComponent]\nfinal class DocsPanelProviderTestChild extends Page\n{\n    protected static ?string \$slug = 'child';\n}\n\nreturn DocsPanelProviderTestChild::class;\n",
        'panels/pages/tags.php' => $resource('DocsPanelProviderTestTagResource'),
        'panels/pages/inline-tags.php' => $resource('DocsPanelProviderTestInlineTagResource'),
    ]);

    $this->links = fn(string $uri): array => $this->visit($uri)->filter('a[href^="/docs-preview/"]')->each(static fn(Crawler $link): string => (string) $link->attr('href'));
});

afterEach(function (): void {
    DocsKernel::restore();
});

it('gives each docs panel the head contract importmap', function (): void {
    $page = $this->visit('/docs-preview/panels/pages/notes/notes');
    $document = $page->filter('script[type="importmap"]');
    $imports = json_decode($document->text(), true, flags: JSON_THROW_ON_ERROR)['imports'];
    $head = require dirname(__DIR__, 3) . '/apps/website/config/importmap.php';

    expect($document->count())->toBe(1)
        ->and($page->filter('script[type="module"]')->text())->toBe('import "/sylament/bootstrap.js";')
        ->and(array_intersect_key($imports, array_flip(['@hotwired/stimulus', '@symfony/ux-live-component', '@sylament/support'])))
        ->toBe(array_intersect_key($head, array_flip(['@hotwired/stimulus', '@symfony/ux-live-component', '@sylament/support'])));
});

it("links the site's favicon in each docs panel, which the browser would otherwise request as /favicon.ico", function (): void {
    $icon = $this->visit('/docs-preview/panels/pages/notes/notes')->filter('link[rel="icon"]');

    expect($icon->count())->toBe(1)
        ->and($icon->attr('href'))->toBe('/favicon.svg');
});

it("serves each page example in a panel of its own, whose sidebar lists only its file's pages", function (): void {
    expect(array_unique(($this->links)('/docs-preview/panels/pages/notes/notes')))->toBe(['/docs-preview/panels/pages/notes/notes'])
        ->and(array_values(array_unique(($this->links)('/docs-preview/panels/pages/nesting/child'))))->toEqualCanonicalizing(['/docs-preview/panels/pages/nesting/parent', '/docs-preview/panels/pages/nesting/child']);
});

it('serves a resource in a panel of its own only when a tag frames one of its pages', function (): void {
    $router = $this::getContainer()->get('router');
    assert($router instanceof RouterInterface);
    $paths = array_map(static fn(Route $route): string => $route->getPath(), $router->getRouteCollection()->all());

    expect(array_unique(($this->links)('/docs-preview/panels/pages/tags/tags')))->toBe(['/docs-preview/panels/pages/tags/tags'])
        ->and($paths)->not->toContain('/docs-preview/panels/pages/inline-tags/tags')
        ->not->toContain('/docs-preview/panels/pages/inline-tags');
});

it('adds no route and no navigation item to any docs panel for a resource its file only registers', function (): void {
    $container = $this::getContainer();
    $panels = $container->get(PanelRegistry::class);
    $router = $container->get('router');
    assert($panels instanceof PanelRegistry && $router instanceof RouterInterface);

    $inline = 'DocsPanelProviderTestInlineTagResource';
    $framed = 'DocsPanelProviderTestTagResource';
    $served = array_map(static fn(Panel $panel): string => $panel->getId(), $panels->all());
    $resourcesOf = static fn(Panel $panel): array => array_map(static fn(string $class): string => (new ReflectionClass($class))->getShortName(), $panel->getResources());
    $itemUrls = static fn(Panel $panel): array => array_map(static fn(NavigationItem $item): string => (string) $item->getUrl(), $panel->getNavigationItems());

    $registered = array_filter($panels->all(), static fn(Panel $panel): bool => in_array($inline, $resourcesOf($panel), true));
    $routeNames = array_keys($router->getRouteCollection()->all());

    expect($served)->toContain('panels.pages.tags')
        ->and($registered)->toBe([])
        ->and(array_filter($routeNames, static fn(string $name): bool => str_contains($name, 'inline-tags')))->toBe([])
        ->and(array_filter($panels->all(), static fn(Panel $panel): bool => in_array($framed, $resourcesOf($panel), true)))->toHaveCount(1)
        ->and(array_merge(...array_map($itemUrls, array_values($panels->all()))))->each->not->toContain('inline-tags');
});
