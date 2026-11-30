<?php

declare(strict_types=1);

use Sylament\Panels\Navigation\NavigationBuilder;
use Sylament\Panels\Navigation\NavigationItem;
use Sylament\Panels\Panel;
use Sylament\Tests\Fixtures\Panels\Selectors;
use Sylament\Tests\Fixtures\Support\Selectors as SupportSelectors;
use Sylament\Tests\Fixtures\Tables\Selectors as TablesSelectors;
use Symfony\Component\DomCrawler\Crawler;

it("wraps the page's live root in the one main landmark the skip link targets, the rest of the shell static around it", function (): void {
    $page = $this->visit('/shell/shelf');

    expect($page->filter('.sy-pa-body ' . Selectors::SKIP_LINK . '.sy-pa-skip-link')->text())->toBe('Skip to content')
        ->and($page->filter(Selectors::MAIN)->count())->toBe(1)
        ->and($page->filter(Selectors::MAIN . Selectors::SKIP_LINK_TARGET . ' ' . Selectors::PAGE)->count())->toBe(1)
        ->and(array_map(fn (string $selector): int => $page->filter($selector)->count(), ['#sy-pa-topbar', Selectors::SIDEBAR, Selectors::SKIP_LINK_TARGET]))->toBe([1, 1, 1])
        ->and($page->filter(SupportSelectors::THEME_SWITCHER)->count())->toBe(1)
        ->and($page->filter(TablesSelectors::LIVE_PROPS . ' ' . SupportSelectors::THEME_SWITCHER)->count())->toBe(0)
        ->and($page->filter(TablesSelectors::LIVE_PROPS . ' ' . Selectors::TOPBAR)->count())->toBe(0)
        ->and($page->filter(TablesSelectors::LIVE_PROPS . ' ' . Selectors::SIDEBAR)->count())->toBe(0)
        ->and($page->filter('.sy-pa-body script')->count())->toBe(0);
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
        ->and($page->filter(Selectors::TOPBAR . ', ' . $overlay)->each(fn (Crawler $element): string => $element->matches(Selectors::TOPBAR) ? 'topbar' : 'overlay'))->toBe(['topbar', 'overlay']);
});

it("carries the panel's brand to the logo at the topbar's start and in the sidebar header", function (): void {
    $page = $this->visit('/panel-branded');
    $logos = fn (string $scope): array => $page->filter($scope . ' ' . Selectors::LOGO)->each(fn (Crawler $logo): array => [$logo->attr('src'), $logo->attr('alt')]);
    $expected = [['/brand/acme.svg', 'Acme logo'], ['/brand/acme-dark.svg', 'Acme logo']];

    expect($logos(Selectors::TOPBAR . ' .sy-pa-topbar-start'))->toBe($expected)
        ->and($logos(Selectors::SIDEBAR))->toBe($expected);
});

it("carries on its root only the shell's own attributes, none named after a layout prop", function (): void {
    $root = $this->visit('/shell/shelf')->filter('body > .sy-pa-body')->getNode(0);

    expect(array_map(static fn (object $attribute): string => $attribute->name, iterator_to_array($root?->attributes ?? [], preserve_keys: false)))->toBe(['class', 'data-controller', 'data-action']);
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

    $panel = Panel::make()->id('panel-counted')->navigation(fn (): NavigationBuilder => $assembled);

    $sidebar = $this->renderTwigComponent('SylamentPanels:Layout', ['panel' => $panel])->crawler()->filter(Selectors::NAVIGATION);

    expect([$sidebar->filter(Selectors::NAVIGATION_ITEM_LABEL)->each(fn (Crawler $label): string => $label->text()), $assembled->calls])->toBe([['Home'], 1]);
});
