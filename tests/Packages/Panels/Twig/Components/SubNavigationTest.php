<?php

declare(strict_types=1);

use Sylament\Tests\Fixtures\Panels\RenderHooksPanelProvider;
use Sylament\Tests\Fixtures\Panels\Selectors;
use Symfony\Component\DomCrawler\Crawler;

it('mounts the narrow-screen menu ahead of the content, and the band once at the edge its position names', function (string $uri, array $order): void {
    $hooks = [
        Selectors::SUB_NAVIGATION_MENU => 'menu',
        Selectors::SUB_NAVIGATION => 'sidebar',
        Selectors::SUB_NAVIGATION_TABS => 'tabs',
        Selectors::PAGE_CONTENT => 'content',
    ];

    $drawn = $this->visit($uri)->filter(implode(', ', array_keys($hooks)))->each(fn (Crawler $node): ?string => array_find($hooks, fn (string $name, string $selector): bool => $node->matches($selector)));

    expect($drawn)->toBe($order);
})->with([
    'start' => ['/navigation-start/banded', ['menu', 'sidebar', 'content']],
    'end' => ['/navigation-band/banded', ['menu', 'content', 'sidebar']],
    'top' => ['/navigation-band/top-banded', ['menu', 'tabs', 'content']],
]);

it("renders Filament's band positions around the narrow-screen menu and around the band at its position, with the page's scopes", function (string $uri, array $positions): void {
    $page = $this->visit($uri)->filter(Selectors::PAGE);

    expect(RenderHooksPanelProvider::markers($page))->toBe(['panels::page.sub-navigation.module-menu.before', 'panels::page.sub-navigation.module-menu.after', ...$positions])
        ->and(RenderHooksPanelProvider::markersAround($page, Selectors::SUB_NAVIGATION_MENU, '[data-fixture-hook*=".module-menu."]'))->toBe(['panels::page.sub-navigation.module-menu.before', Selectors::SUB_NAVIGATION_MENU, 'panels::page.sub-navigation.module-menu.after'])
        ->and($page->filter('.sy-pa-sub-navigation-mobile-menu-render-hook-ctn')->each(static fn (Crawler $container): array => RenderHooksPanelProvider::markers($container)))->toBe([['panels::page.sub-navigation.module-menu.before'], ['panels::page.sub-navigation.module-menu.after']])
        ->and(RenderHooksPanelProvider::markers($page->filter(Selectors::SUB_NAVIGATION)))->toBe(array_values(array_filter($positions, static fn (string $position): bool => str_contains($position, '.sidebar.'))));
})->with([
    'at the start' => ['/navigation-start/banded', ['panels::page.sub-navigation.start.before', 'panels::page.sub-navigation.sidebar.before', 'panels::page.sub-navigation.sidebar.after', 'panels::page.sub-navigation.start.after']],
    'on top' => ['/navigation-start/top-banded', ['panels::page.sub-navigation.top.before', 'panels::page.sub-navigation.top.after']],
    'at the end' => ['/navigation-band/banded', ['panels::page.sub-navigation.end.before', 'panels::page.sub-navigation.sidebar.before', 'panels::page.sub-navigation.sidebar.after', 'panels::page.sub-navigation.end.after']],
]);
