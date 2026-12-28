<?php

declare(strict_types=1);

use Sylament\Tests\Fixtures\Entity\Article;
use Sylament\Tests\Fixtures\Panels\RenderHooksPanelProvider;
use Sylament\Tests\Fixtures\Panels\Selectors;
use Sylament\Tests\Fixtures\Support\Selectors as SupportSelectors;
use Sylament\Tests\Fixtures\Tables\Selectors as TablesSelectors;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;

it("opens the sidebar from one toggle button and ends on the user menu, which opens clear of the bar's clip, holding no live root of its own on a panel with nothing to search", function (): void {
    $page = $this->visit('/shell/shelf');
    $toggle = $page->filter('[aria-controls="' . Selectors::SIDEBAR_ID . '"]');

    expect($toggle->count())->toBe(1)
        ->and($page->filter(Selectors::TOPBAR . ' button[aria-controls="' . Selectors::SIDEBAR_ID . '"][aria-expanded="false"][aria-label="Toggle sidebar"][data-sylament--panels--sidebar-target="toggleButton"]')->count())->toBe(1)
        ->and($toggle->attr('data-action'))->toBe('sylament--panels--sidebar#toggle')
        ->and($page->filter(Selectors::TOPBAR . ' .sy-pa-topbar-end ' . SupportSelectors::DROPDOWN . SupportSelectors::TELEPORTED_DROPDOWN . ' ' . Selectors::USER_MENU_TRIGGER)->count())->toBe(1)
        ->and($page->filter(Selectors::GLOBAL_SEARCH)->count())->toBe(0)
        ->and($page->filter(Selectors::LIVE_TOPBAR . ' ' . TablesSelectors::LIVE_PROPS)->count())->toBe(0);
});

it("mounts the global search as the one live root inside the live topbar, beside the user menu and ahead of it, on a panel with a searchable resource", function (): void {
    $page = $this->visit('/admin/articles');
    $end = Selectors::TOPBAR . ' .sy-pa-topbar-end ';

    expect($page->filter(Selectors::LIVE_TOPBAR . ' ' . TablesSelectors::LIVE_PROPS)->each(fn(Crawler $root): bool => $root->matches($end . Selectors::GLOBAL_SEARCH)))->toBe([true])
        ->and($page->filter(Selectors::GLOBAL_SEARCH . ' ' . Selectors::USER_MENU_TRIGGER)->count())->toBe(0)
        ->and($page->filter($end . Selectors::GLOBAL_SEARCH . ', ' . $end . Selectors::USER_MENU_TRIGGER)->each(fn(Crawler $element): string => $element->matches(Selectors::GLOBAL_SEARCH) ? 'search' : 'user menu'))->toBe(['search', 'user menu']);
});

it("renders an end block in the topbar's end, ahead of the user menu", function (): void {
    $topbar = $this->renderTwigComponent('SylamentPanels:Topbar', blocks: ['end' => '<a href="/help">Help</a>'])->crawler();
    $end = '.sy-pa-topbar-end ';

    expect($topbar->filter($end . 'a[href="/help"], ' . $end . Selectors::USER_MENU_TRIGGER)->each(fn(Crawler $element): string => $element->text() === 'Help' ? 'end' : 'user menu'))->toBe(['end', 'user menu']);
});

it("renders Filament's topbar positions at the bar's start and end, around the logo and around the global search mount", function (): void {
    $topbar = $this->visit('/render-hooks/hooked-page')->filter(Selectors::TOPBAR);

    expect(RenderHooksPanelProvider::markers($topbar))->toBe([
        'panels::topbar.start', 'panels::topbar.logo.before', 'panels::topbar.logo.after',
        'panels::global-search.before', 'panels::global-search.start', 'panels::global-search.end', 'panels::global-search.after',
        'panels::user-menu.before', 'panels::user-menu.after', 'panels::topbar.end',
    ])
        ->and(RenderHooksPanelProvider::markers($topbar->filter('.sy-pa-topbar-start')))->toBe(['panels::topbar.logo.before', 'panels::topbar.logo.after'])
        ->and(RenderHooksPanelProvider::markersAround($topbar->filter('.sy-pa-topbar-end'), Selectors::GLOBAL_SEARCH, '[data-fixture-hook^="panels::global-search"]'))
        ->toBe(['panels::global-search.before', Selectors::GLOBAL_SEARCH, 'panels::global-search.start', 'panels::global-search.end', 'panels::global-search.after'])
        ->and(RenderHooksPanelProvider::markers($topbar->filter('.sy-pa-topbar-end')))->not->toContain('panels::topbar.end');
});

it("renders global search's positions on a topbar with nothing to search", function (): void {
    $this::getContainer()->get('request_stack')->push(new Request(attributes: ['_sylament_panel' => 'render-hooks']));

    $topbar = $this->renderTwigComponent('SylamentPanels:Topbar')->crawler();

    expect(RenderHooksPanelProvider::markers($topbar->filter('.sy-pa-topbar-end')))->toBe(['panels::global-search.before', 'panels::global-search.after', 'panels::user-menu.before', 'panels::user-menu.after'])
        ->and($topbar->filter(Selectors::GLOBAL_SEARCH))->toHaveCount(0);
});

it("renders live from an application's own layout by its bare tag", function (): void {
    expect($this->visit('/panel-live-shell/own-layout')->filter('.fixture-live-shell-layout ' . Selectors::LIVE_TOPBAR . ' ' . Selectors::TOPBAR))->toHaveCount(1);
});

it("re-renders top navigation's badges on refresh-topbar and on the window's sy:refresh-topbar", function (): void {
    $this->seed(new Article('First'));
    $request = Request::create('/panel-top-navigation/notes-page');
    $request->attributes->set('_sylament_panel', 'panel-top-navigation');
    $request->setSession(new Session(new MockArraySessionStorage()));
    $this::getContainer()->get('request_stack')->push($request);

    $topbar = $this->createLiveComponent('SylamentPanels:LiveTopbar');
    $root = $topbar->render()->crawler()->filter(Selectors::LIVE_TOPBAR);
    $badge = fn(Crawler $render): string => $render->filter(Selectors::TOPBAR . ' a[href="/drafts"] ' . SupportSelectors::BADGE)->text();

    $this->seed(new Article('Second'));

    expect($badge($root))->toBe('1')
        ->and(array_column(json_decode((string) $root->attr('data-live-listeners-value'), true, flags: JSON_THROW_ON_ERROR), 'event'))->toBe(['refresh-topbar'])
        ->and(explode(' ', (string) $root->attr('data-action')))->toContain('sy:refresh-topbar@window->live#$render')
        ->and($badge($topbar->emit('refresh-topbar')->render()->crawler()))->toBe('2');
});
