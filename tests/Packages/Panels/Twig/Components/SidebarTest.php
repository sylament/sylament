<?php

declare(strict_types=1);

use Sylament\Tests\Fixtures\Actions\Selectors as ActionsSelectors;
use Sylament\Tests\Fixtures\Entity\Article;
use Sylament\Tests\Fixtures\Panels\Pages\PublishingDeskPage;
use Sylament\Tests\Fixtures\Panels\RenderHooksPanelProvider;
use Sylament\Tests\Fixtures\Panels\Selectors;
use Sylament\Tests\Fixtures\Support\Selectors as SupportSelectors;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\HttpFoundation\Request;

it("is the drawer the sidebar controller opens, its navigation landmark holding one group per navigation group in the panel's order", function (): void {
    $page = $this->visit('/shell/shelf');

    expect($page->filter(Selectors::SIDEBAR . '[data-sylament--panels--sidebar-target="sidebar"] ' . Selectors::NAVIGATION)->count())->toBe(1)
        ->and($page->filter(Selectors::NAVIGATION . ' ' . Selectors::NAVIGATION_GROUP)->each(fn (Crawler $group): ?string => $group->attr('data-group-label')))->toBe([null, 'Library', 'Archive', 'Help']);
});

it("numbers each group's item list by its position, a group without a label included, and points each disclosure at its own list", function (): void {
    $page = $this->visit('/shell/shelf');
    $lists = $page->filter(Selectors::NAVIGATION . ' ' . Selectors::NAVIGATION_GROUP)->each(fn (Crawler $group): ?string => $group->filter('ul')->attr('id'));

    expect($lists)->toBe(array_map(Selectors::navigationGroupItemsId(...), [0, 1, 2, 3]))
        ->and($page->filter(Selectors::NAVIGATION . ' ' . Selectors::NAVIGATION_GROUP_TOGGLE)->each(fn (Crawler $toggle): array => [$toggle->attr('aria-controls'), $toggle->closest(Selectors::NAVIGATION_GROUP)?->filter('ul')->attr('id')]))
        ->toBe([[Selectors::navigationGroupItemsId(1), Selectors::navigationGroupItemsId(1)], [Selectors::navigationGroupItemsId(2), Selectors::navigationGroupItemsId(2)]]);
});

it("renders Filament's sidebar positions at its start and its foot, around the logo and at the edges of the navigation, on the page and on a refresh", function (): void {
    $sidebar = $this->visit('/render-hooks/hooked-page')->filter(Selectors::SIDEBAR);
    $positions = ['panels::sidebar.start', 'panels::sidebar.logo.before', 'panels::sidebar.logo.after', 'panels::sidebar.nav.start', 'panels::sidebar.nav.end', 'panels::sidebar.footer'];

    $request = Request::create('/render-hooks/hooked-page');
    $request->attributes->set('_sylament_panel', 'render-hooks');
    $this::getContainer()->get('request_stack')->push($request);
    $live = $this->createLiveComponent('SylamentPanels:LiveSidebar');
    $live->render();

    expect(RenderHooksPanelProvider::markers($sidebar))->toBe($positions)
        ->and(RenderHooksPanelProvider::markers($live->refresh()->render()->crawler()->filter(Selectors::SIDEBAR)))->toBe($positions)
        ->and(RenderHooksPanelProvider::markersAround($sidebar->filter('.sy-pa-sidebar-header'), '.sy-pa-sidebar-header-logo-ctn'))->toBe(['panels::sidebar.logo.before', '.sy-pa-sidebar-header-logo-ctn', 'panels::sidebar.logo.after'])
        ->and(RenderHooksPanelProvider::markersAround($sidebar->filter(Selectors::NAVIGATION), '.sy-pa-sidebar-nav-groups'))->toBe(['panels::sidebar.nav.start', '.sy-pa-sidebar-nav-groups', 'panels::sidebar.nav.end']);
});

it("renders live from an application's own layout by its bare tag, under the id the topbar's drawer toggle names", function (): void {
    $layout = $this->visit('/panel-live-shell/own-layout')->filter('.fixture-live-shell-layout');

    expect($layout->filter(Selectors::LIVE_SIDEBAR . ' ' . Selectors::NAVIGATION))->toHaveCount(1)
        ->and($layout->filter(Selectors::TOPBAR . ' button[aria-controls="' . Selectors::SIDEBAR_ID . '"][data-sylament--panels--sidebar-target="toggleButton"]'))->toHaveCount(1);
});

it("re-renders its badges on refresh-sidebar, which a page action emits and an action dispatches, and on the window's sy:refresh-sidebar", function (): void {
    $this->seed(new Article('First'));
    $request = Request::create('/panel-live-shell/publishing-desk');
    $request->attributes->set('_sylament_panel', 'panel-live-shell');
    $this::getContainer()->get('request_stack')->push($request);

    $sidebar = $this->createLiveComponent('SylamentPanels:LiveSidebar');
    $root = $sidebar->render()->crawler()->filter(Selectors::LIVE_SIDEBAR);
    $badge = fn (Crawler $render): string => $render->filter(Selectors::NAVIGATION_ITEM . ' a[href="/drafts"] ' . SupportSelectors::BADGE)->text();
    $desk = $this->createLiveComponent(PublishingDeskPage::class, ['panelId' => 'panel-live-shell'])->callAction('draft')->render()->crawler();

    expect($badge($root))->toBe('1')
        ->and(array_column(json_decode((string) $root->attr('data-live-listeners-value'), true, flags: JSON_THROW_ON_ERROR), 'event'))->toBe(['refresh-sidebar'])
        ->and(explode(' ', (string) $root->attr('data-action')))->toContain('sy:refresh-sidebar@window->live#$render')
        ->and(array_column(json_decode((string) $desk->filter(Selectors::PAGE)->attr('data-live-events-to-emit-value'), true, flags: JSON_THROW_ON_ERROR), 'event'))->toBe(['refresh-sidebar', 'refresh-topbar'])
        ->and($desk)->toContainElement(ActionsSelectors::dispatchedEvent('refresh-sidebar'))
        ->and($badge($sidebar->emit('refresh-sidebar')->render()->crawler()))->toBe('2');
});
