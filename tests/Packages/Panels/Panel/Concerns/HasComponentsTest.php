<?php

declare(strict_types=1);

use Sylament\Panels\Pages\Dashboard;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Panels\PanelRegistry;
use Sylament\Panels\Resources\ResourceRegistry;
use Sylament\Tests\Fixtures\Panels\Discovery\Alpha\Pages\DeskPage;
use Sylament\Tests\Fixtures\Panels\Discovery\Alpha\Resources\Archive\ShelfResource;
use Sylament\Tests\Fixtures\Panels\Discovery\Alpha\Resources\LedgerResource;
use Sylament\Tests\Fixtures\Panels\Discovery\Alpha\ResourcesExtra\ExtraResource;
use Sylament\Tests\Fixtures\Panels\Discovery\Beta\Pages\BetaPage;
use Sylament\Tests\Fixtures\Panels\Discovery\Beta\Resources\BetaResource;
use Sylament\Tests\Fixtures\Panels\Pages\AttributedSignInPage;
use Sylament\Tests\Fixtures\Panels\Pages\SluggedSettingsPage;
use Sylament\Tests\Fixtures\Panels\Resources\ArticleResource;
use Sylament\Tests\Fixtures\Panels\Resources\OrderLineResource;
use Sylament\Tests\Fixtures\Panels\Selectors;

it('accumulates pages and resources across calls, mounting a repeated entry once and no registered resource it does not list', function (): void {
    $routes = $this->loadPanelRoutes(new PanelRegistry([new class extends PanelProvider {
        public function panel(Panel $panel): Panel
        {
            return $panel->id('panel-components')->path('panel-components')
                ->pages([SluggedSettingsPage::class, Dashboard::class])
                ->pages([Dashboard::class, AttributedSignInPage::class])
                ->resources([ArticleResource::class, ArticleResource::class])
                ->resources([OrderLineResource::class]);
        }
    }]), $this::getContainer()->get(ResourceRegistry::class));

    expect($routes->get('sylament.panel-components.pages.settings')?->getPath())->toBe('/panel-components/settings')
        ->and($routes->get('sylament.panel-components.pages.dashboard')?->getPath())->toBe('/panel-components')
        ->and($routes->get('sylament.panel-components.pages.sign-in')?->getPath())->toBe('/panel-components/sign-in')
        ->and($routes->get('sylament.panel-components.resources.articles.index')?->getPath())->toBe('/panel-components/articles')
        ->and($routes->get('sylament.panel-components.resources.order-lines.index')?->getPath())->toBe('/panel-components/order-lines')
        ->and($routes->get('sylament.panel-components.resources.scoped-articles.index'))->toBeNull();
});

describe('discovery', function (): void {
    beforeEach(function (): void {
        $this->panel = fn(string $id): Panel => $this::getContainer()->get(PanelRegistry::class)->get($id) ?? throw new LogicException("No panel {$id}.");
    });

    it('lists the registered resources and pages under the namespace it discovers, sub-namespaces included, and no sibling namespace, opted-out class, resource page or simple page', function (): void {
        $alpha = ($this->panel)('discover-alpha');
        $empty = Panel::make()->id('discover-empty')
            ->discoverResources(in: '/nowhere', for: 'Sylament\\Tests\\Fixtures\\Panels\\Discovery\\Nowhere')
            ->discoverPages(in: '/nowhere', for: 'Sylament\\Tests\\Fixtures\\Panels\\Discovery\\Nowhere');

        expect($alpha->getResources())->toBe([LedgerResource::class, ShelfResource::class])
            ->and($alpha->getPages())->toBe([DeskPage::class])
            ->and($empty->getResources())->toBe([])
            ->and($empty->getPages())->toBe([]);
    });

    it('lets a second panel discover another namespace without the first panel listing its classes', function (): void {
        $beta = ($this->panel)('discover-beta');

        expect($beta->getResources())->toBe([BetaResource::class])
            ->and($beta->getPages())->toBe([BetaPage::class])
            ->and(($this->panel)('discover-alpha')->getResources())->not->toContain(BetaResource::class);
    });

    it('keeps the directories it was given and the namespaces trimmed of their backslashes', function (): void {
        $alpha = ($this->panel)('discover-alpha');
        $root = dirname(__DIR__, 4) . '/Fixtures/src/Panels/Discovery';

        expect($alpha->getResourceDirectories())->toBe(["{$root}/Alpha/Resources"])
            ->and($alpha->getResourceNamespaces())->toBe(['sylament\\tests\\fixtures\\panels\\discovery\\alpha\\resources'])
            ->and($alpha->getPageDirectories())->toBe(["{$root}/Alpha"])
            ->and($alpha->getPageNamespaces())->toBe(['Sylament\\Tests\\Fixtures\\Panels\\Discovery\\Alpha']);
    });

    it('accumulates the directories and namespaces of each call, and lists a class its namespaces both reach once', function (): void {
        $panel = Panel::make()->id('discover-twice')
            ->discoverResources(in: '/one', for: 'Sylament\\Tests\\Fixtures\\Panels\\Discovery\\Alpha\\Resources')
            ->discoverResources(in: '/two', for: 'Sylament\\Tests\\Fixtures\\Panels\\Discovery\\Alpha')
            ->discoverPages(in: '/three', for: 'Sylament\\Tests\\Fixtures\\Panels\\Discovery\\Alpha\\Pages');

        expect($panel->getResourceDirectories())->toBe(['/one', '/two'])
            ->and($panel->getResourceNamespaces())->toBe(['Sylament\\Tests\\Fixtures\\Panels\\Discovery\\Alpha\\Resources', 'Sylament\\Tests\\Fixtures\\Panels\\Discovery\\Alpha'])
            ->and($panel->getResources())->toBe([ShelfResource::class, LedgerResource::class, ExtraResource::class])
            ->and($panel->getPageDirectories())->toBe(['/three']);
    });

    it('does nothing for a blank directory or namespace, not even storing the other', function (string $in, string $for): void {
        $panel = Panel::make()->id('discover-blank')->discoverResources(in: $in, for: $for)->discoverPages(in: $in, for: $for);

        expect($panel->getResources())->toBe([])
            ->and($panel->getPages())->toBe([])
            ->and($panel->getResourceDirectories())->toBe([])
            ->and($panel->getResourceNamespaces())->toBe([])
            ->and($panel->getPageDirectories())->toBe([])
            ->and($panel->getPageNamespaces())->toBe([]);
    })->with([
        'a blank directory' => ['', 'Sylament\\Tests\\Fixtures\\Panels\\Discovery\\Alpha'],
        'a blank namespace' => ['/one', ''],
        'a namespace of whitespace' => ['/one', "  \n"],
        'a namespace of backslashes' => ['/one', '\\\\'],
    ]);

    it('refuses a wildcard in the namespace, which Filament resolves per directory', function (): void {
        expect(fn(): Panel => Panel::make()->id('discover-wildcard')->discoverResources(in: '/one', for: 'App\\*\\Resources'))->toThrow(LogicException::class, 'has no wildcard namespaces')
            ->and(fn(): Panel => Panel::make()->id('discover-wildcard')->discoverPages(in: '/one', for: 'App\\*'))->toThrow(LogicException::class, 'has no wildcard namespaces');
    });

    it('refuses to discover on a panel built with new, naming Panel::make()', function (): void {
        expect(fn(): Panel => new Panel()->id('discover-new')->discoverResources(in: '/one', for: 'App\\Resources'))->toThrow(LogicException::class, 'Panel::make()')
            ->and(fn(): Panel => new Panel()->id('discover-new')->discoverPages(in: '/one', for: 'App\\Pages'))->toThrow(LogicException::class, 'Panel::make()');
    });

    it('mounts a discovered page and a discovered resource at their routes', function (): void {
        expect($this->visit('/discover-alpha/desk-page')->filter(Selectors::PAGE_HEADING)->text())->toBe('Desk Page')
            ->and($this->visit('/discover-alpha/ledgers')->filter(Selectors::PAGE_HEADING)->text())->toBe('Articles');
    });

    it('draws discovered resources and pages in the navigation after the explicit ones, in class order', function (): void {
        $page = $this->visit('/discover-alpha/desk-page');

        expect($page->filter(Selectors::NAVIGATION . ' ' . Selectors::NAVIGATION_ITEM_LABEL)->each(fn($label): string => $label->text()))->toBe(['Desk Page', 'Articles']);
    });
});
