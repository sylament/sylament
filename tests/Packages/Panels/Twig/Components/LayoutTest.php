<?php

declare(strict_types=1);

use Sylament\Panels\EventListener\LivePagePathListener;
use Sylament\Panels\Navigation\NavigationBuilder;
use Sylament\Panels\Navigation\NavigationItem;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelRegistry;
use Sylament\Panels\Routing\PanelRouteLoader;
use Sylament\Tests\Fixtures\Panels\Selectors;
use Sylament\Tests\Fixtures\Support\Selectors as SupportSelectors;
use Sylament\Tests\Fixtures\Tables\TablePageController;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;

it("wraps the page's live root in the one main landmark the skip link targets, the live topbar and sidebar beside it", function (): void {
    $page = $this->visit('/shell/shelf');

    expect($page->filter('.sy-pa-body ' . Selectors::SKIP_LINK . '.sy-pa-skip-link')->text())->toBe('Skip to content')
        ->and($page->filter(Selectors::SKIP_LINK)->attr('data-turbo'))->toBe('false')
        ->and($page->filter(Selectors::MAIN)->count())->toBe(1)
        ->and($page->filter(Selectors::MAIN . Selectors::SKIP_LINK_TARGET . ' ' . Selectors::PAGE)->count())->toBe(1)
        ->and(array_map(fn(string $selector): int => $page->filter($selector)->count(), ['#sy-pa-topbar', Selectors::SIDEBAR, Selectors::SKIP_LINK_TARGET]))->toBe([1, 1, 1])
        ->and($page->filter(Selectors::LIVE_TOPBAR . ' ' . Selectors::TOPBAR . ' ' . SupportSelectors::THEME_SWITCHER)->count())->toBe(1)
        ->and($page->filter(Selectors::LIVE_SIDEBAR . ' ' . Selectors::NAVIGATION)->count())->toBe(1)
        ->and($page->filter(Selectors::LIVE_TOPBAR . ' ' . Selectors::PAGE . ', ' . Selectors::LIVE_SIDEBAR . ' ' . Selectors::PAGE)->count())->toBe(0)
        ->and($page->filter('.sy-pa-body script')->count())->toBe(0);
});

it("renders the shell of the panel serving the page live, its markup the static shell's apart from the live roots' attributes and the logo's home link", function (string $uri, string $panelId): void {
    $live = $this->visit($uri);

    $request = Request::create($uri);
    // The page's visit left the token storage tracking its use, which reads the session once the sidebar asks a resource.
    $request->setSession(new Session(new MockArraySessionStorage()));
    $request->attributes->add(array_diff_key($this::getContainer()->get('router')->matchRequest($request), ['_sylament_panel' => true]));
    $request->attributes->set(LivePagePathListener::PAGE_PATH_ATTRIBUTE, $uri);
    $this::getContainer()->get('request_stack')->push($request);
    $this::getContainer()->get('router')->getContext()->setParameter(PanelRouteLoader::LIVE_PREFIX, mb_ltrim($uri, '/') . '/_live');
    $static = $this->renderTwigComponent('SylamentPanels:Layout', ['panel' => $this::getContainer()->get(PanelRegistry::class)->get($panelId)])->crawler();

    $roots = array_values(array_filter([Selectors::TOPBAR_ROOT, Selectors::SIDEBAR], fn(string $root): bool => $live->filter($root)->count() > 0));

    foreach ($live->filter(Selectors::LOGO) as $logo) {
        $link = $logo->parentNode;

        if ($link instanceof DOMElement && $link->tagName === 'a' && $link->parentNode instanceof DOMNode) {
            while ($link->firstChild instanceof DOMNode) {
                $link->parentNode->insertBefore($link->firstChild, $link);
            }

            $link->parentNode->removeChild($link);
        }
    }

    expect($live->filter(Selectors::LIVE_TOPBAR . ', ' . Selectors::LIVE_SIDEBAR)->count())->toBe(count($roots))
        ->and($static->filter('[data-live-name-value^="SylamentPanels:Live"]')->count())->toBe(0)
        ->and(array_map(fn(string $root): string => static::withoutLiveAttributes($live->filter($root)), $roots))
        ->toBe(array_map(fn(string $root): string => static::withoutLiveAttributes($static->filter($root)), $roots));
})->with([
    'a topbar over a sidebar' => ['/shell/shelf', 'shell'],
    'the icon rail' => ['/panel-rail/notes-page', 'panel-rail'],
    'no topbar, a fully collapsible sidebar' => ['/panel-topbarless', 'panel-topbarless'],
    'top navigation' => ['/panel-top-navigation/notes-page', 'panel-top-navigation'],
    'a fully collapsible sidebar under a topbar' => ['/panel-fully-collapsible/notes-page', 'panel-fully-collapsible'],
    'no navigation' => ['/panel-navigationless/notes-page', 'panel-navigationless'],
]);

it('renders the static shell for a panel built by hand, though the request carries its id', function (): void {
    $this::getContainer()->get('request_stack')->push(new Request(attributes: ['_sylament_panel' => 'shell']));

    $layout = $this->renderTwigComponent('SylamentPanels:Layout', ['panel' => Panel::make()->id('shell')->brandName('Handmade')->homeUrl('/handmade')->navigationItems([NavigationItem::make('Handmade')->url('/handmade')])])->crawler();

    expect($layout->filter('[data-controller~="live"]'))->toHaveCount(0)
        ->and($layout->filter(Selectors::SIDEBAR . ' ' . Selectors::NAVIGATION_ITEM_LABEL)->each(fn(Crawler $label): string => $label->text()))->toBe(['Handmade'])
        ->and($layout->filter(Selectors::LOGO)->each(fn(Crawler $logo): array => [$logo->text(), $logo->closest('a')?->attr('href')]))->toBe([['Handmade', '/handmade'], ['Handmade', '/handmade']]);
});

it('draws the static shell of a panel with global search on a route no panel page serves, without the search, whose panel such a request does not name', function (string $panelId, string $region): void {
    $request = Request::create(TablePageController::url('Tables:AlignedColumnsTable'));
    $request->attributes->add($this::getContainer()->get('router')->matchRequest($request));
    $this::getContainer()->get('request_stack')->push($request);

    $layout = $this->renderTwigComponent('SylamentPanels:Layout', ['panel' => $this::getContainer()->get(PanelRegistry::class)->get($panelId)])->crawler();

    expect($layout->filter($region))->toHaveCount(1)
        ->and($layout->filter(Selectors::GLOBAL_SEARCH))->toHaveCount(0);
})->with([
    'in the topbar' => ['gated-desk', Selectors::TOPBAR_ROOT],
    'in the sidebar of a panel without a topbar' => ['panel-topbarless', Selectors::SIDEBAR],
]);

it("leaves the static shell's logo unlinked for a panel with no homeUrl, whatever routes it has", function (): void {
    $layout = $this->renderTwigComponent('SylamentPanels:Layout', ['panel' => Panel::make()->id('unrouted')->brandName('Unrouted')])->crawler();

    expect($layout->filter(Selectors::LOGO)->each(fn(Crawler $logo): array => [$logo->text(), $logo->closest('a')?->attr('href')]))->toBe([['Unrouted', null], ['Unrouted', null]]);
});

it("wires the drawer to the shell root, opened by the topbar's toggle and closed by the overlay or Escape", function (): void {
    $page = $this->visit('/shell/shelf');
    $root = '.sy-pa-body[data-controller="sylament--panels--sidebar"]';
    $overlay = $root . ' [data-action~="click->sylament--panels--sidebar#close"]';

    expect($page->filter($root . '[data-action~="keydown@window->sylament--panels--sidebar#closeOnEscape"]')->count())->toBe(1)
        ->and($page->filter($root . ' ' . Selectors::TOPBAR . ' button[data-action~="sylament--panels--sidebar#toggle"]')->count())->toBe(1)
        ->and($page->filter($overlay)->count())->toBe(1)
        ->and($page->filter($root . ' ' . Selectors::SIDEBAR)->count())->toBe(1)
        ->and($page->filter($overlay . ' ' . Selectors::SIDEBAR)->count())->toBe(0)
        ->and($page->filter(Selectors::SIDEBAR . ' [data-action~="click->sylament--panels--sidebar#close"]')->count())->toBe(0)
        ->and($page->filter(Selectors::TOPBAR . ', ' . $overlay)->each(fn(Crawler $element): string => $element->matches(Selectors::TOPBAR) ? 'topbar' : 'overlay'))->toBe(['topbar', 'overlay']);
});

it("carries the panel's brand to the logo at the topbar's start and in the sidebar header", function (): void {
    $page = $this->visit('/panel-branded');
    $logos = fn(string $scope): array => $page->filter($scope . ' ' . Selectors::LOGO)->each(fn(Crawler $logo): array => [$logo->attr('src'), $logo->attr('alt')]);
    $expected = [['/brand/acme.svg', 'Acme logo'], ['/brand/acme-dark.svg', 'Acme logo']];

    expect($logos(Selectors::TOPBAR . ' .sy-pa-topbar-start'))->toBe($expected)
        ->and($logos(Selectors::SIDEBAR))->toBe($expected);
});

it("links the logo of the panel serving the page to its home URL, else to the panel's URL, and leaves a panel without a logo or a brand name without a link", function (): void {
    $links = fn(string $uri, string $scope): array => $this->visit($uri)->filter($scope . ' ' . Selectors::LOGO)->each(fn(Crawler $logo): ?string => $logo->closest('a')?->attr('href'));

    expect($links('/panel-branded', Selectors::TOPBAR))->toBe(['/welcome', '/welcome'])
        ->and($links('/panel-branded', Selectors::SIDEBAR))->toBe(['/welcome', '/welcome'])
        ->and($links('/panel-topbarless', Selectors::SIDEBAR))->toBe(['http://localhost/panel-topbarless'])
        ->and($this->visit('/shell/shelf')->filter(Selectors::TOPBAR . ' a .sy-pa-logo, ' . Selectors::TOPBAR . ' .sy-pa-topbar-start a, ' . Selectors::SIDEBAR . ' .sy-pa-sidebar-header-logo-ctn a'))->toHaveCount(0);
});

it("carries on its root only the shell's own attributes, none named after a layout prop", function (): void {
    $root = $this->visit('/shell/shelf')->filter('body > .sy-pa-body')->getNode(0);

    expect(array_map(static fn(object $attribute): string => $attribute->name, iterator_to_array($root?->attributes ?? [], preserve_keys: false)))->toBe(['class', 'data-controller', 'data-action']);
});

it("assembles the panel's navigation once for the sidebar it draws", function (): void {
    $assembled = new class extends NavigationBuilder {
        public int $calls = 0;

        public function getNavigation(): array
        {
            $this->calls++;

            return parent::getNavigation();
        }
    };
    $assembled->items([NavigationItem::make('Home')->url('/home')]);

    $panel = Panel::make()->id('panel-counted')->navigation(fn(): NavigationBuilder => $assembled);

    $sidebar = $this->renderTwigComponent('SylamentPanels:Layout', ['panel' => $panel])->crawler()->filter(Selectors::NAVIGATION);

    expect([$sidebar->filter(Selectors::NAVIGATION_ITEM_LABEL)->each(fn(Crawler $label): string => $label->text()), $assembled->calls])->toBe([['Home'], 1]);
});
