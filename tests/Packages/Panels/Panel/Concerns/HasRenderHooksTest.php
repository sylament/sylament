<?php

declare(strict_types=1);

use Sylament\Tests\Fixtures\Entity\Garden;
use Sylament\Tests\Fixtures\Entity\Seedling;
use Sylament\Tests\Fixtures\Panels\Pages\HookedPage;
use Sylament\Tests\Fixtures\Panels\RenderHooksPanelProvider;
use Sylament\Tests\Fixtures\Panels\Resources\Pages\EditGarden;
use Sylament\Tests\Fixtures\Panels\Resources\RelationManagers\HookedSeedlingsRelationManager;
use Sylament\Tests\Fixtures\Panels\Selectors;
use Sylament\Tests\Fixtures\Schemas\HookLog;
use Sylament\Tests\Fixtures\Tables\Selectors as TablesSelectors;
use Symfony\Component\DomCrawler\Crawler;

describe('document', function (): void {
    it("renders the panel's hooks at every position of the document and the panel shell, the app-wide hook of a scope before the panel's", function (): void {
        $page = $this->visit('/render-hooks/hooked-page');

        expect(RenderHooksPanelProvider::markers($page))->toBe([
            'panels::head.start', 'panels::styles.before', 'panels::styles.after', 'panels::scripts.before', 'panels::scripts.after', 'panels::head.end',
            'panels::body.start', 'app-wide scoped', 'panel scoped',
            'panels::topbar.before',
            'panels::topbar.start', 'panels::topbar.logo.before', 'panels::topbar.logo.after', 'panels::global-search.before', 'panels::global-search.start', 'panels::global-search.end', 'panels::global-search.after', 'panels::user-menu.before', 'panels::user-menu.after', 'panels::topbar.end',
            'panels::topbar.after',
            'panels::layout.start',
            'panels::sidebar.start', 'panels::sidebar.logo.before', 'panels::sidebar.logo.after', 'panels::sidebar.nav.start', 'panels::sidebar.nav.end', 'panels::sidebar.footer',
            'panels::content.before', 'panels::content.start',
            'panels::page.start', 'panels::page.header.heading.before', 'panels::page.header.heading.after', 'panels::page.header.actions.before', 'panels::page.header.actions.after', 'panels::page.end',
            'panels::content.end', 'panels::content.after', 'panels::footer', 'panels::layout.end',
            'panels::body.end',
        ])
            ->and(RenderHooksPanelProvider::markers($page->filter('head')))->toHaveCount(6)
            ->and(RenderHooksPanelProvider::markers($page->filter('main')))->toHaveCount(8)
            ->and(RenderHooksPanelProvider::markers($page->filter('main ' . Selectors::PAGE)))->toHaveCount(6);
    });

    it("renders the panel's hooks at every position of the simple shell", function (): void {
        $page = $this->visit('/render-hooks/hooked-simple-page');

        expect(RenderHooksPanelProvider::markers($page->filter('body')))->toBe([
            'panels::body.start', 'panels::simple-layout.start', 'panels::user-menu.before', 'panels::user-menu.after', 'panels::simple-page.start', 'panels::simple-page.end', 'panels::footer', 'panels::simple-layout.end', 'panels::body.end',
        ]);
    });

    it("leaves another panel's documents without the panel's hooks", function (): void {
        expect($this->visit('/panel-routing/settings')->filter('[data-fixture-hook]'))->toHaveCount(0);
    });
});

describe('live requests', function (): void {
    it("renders the panel's hook in a page's partial on a live re-render", function (): void {
        $hooked = $this->createLiveComponent(HookedPage::class, ['panelId' => 'render-hooks'])->refresh()->render()->crawler();

        expect($hooked)->toContainElement('p.fixture-panel-hook', 'render-hooks');
    });

    it("renders the panel's hook in a relation manager's cell on its own live request, and another panel's manager without it", function (): void {
        $garden = new Garden('Kitchen');
        $kale = new Seedling('Kale');
        $kale->garden = $garden;
        $this->seed($garden, $kale);

        $mount = fn(string $panelId): Crawler => $this->createLiveComponent(HookedSeedlingsRelationManager::class, ['ownerRecord' => (string) $garden->id, 'pageClass' => EditGarden::class, 'panelId' => $panelId])
            ->refresh()
            ->render()
            ->crawler();
        $elsewhere = $mount('relations');

        expect($mount('render-hooks'))->toContainElement('p.fixture-panel-hook', 'render-hooks')
            ->and($elsewhere->filter(TablesSelectors::ROW))->toHaveCount(1)
            ->and($elsewhere->filter('p.fixture-panel-hook'))->toHaveCount(0);
    });

    it("renders the panel's hook inside each action of a batch", function (): void {
        $this->createLiveComponent(HookedPage::class, ['panelId' => 'render-hooks'])->emit('fixture-batch');

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe([
            '<p class="fixture-panel-hook">render-hooks</p>',
            '<p class="fixture-panel-hook">render-hooks</p>',
        ]);
    });
});
