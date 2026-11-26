<?php

declare(strict_types=1);

use Sylament\Tests\Fixtures\Entity\Garden;
use Sylament\Tests\Fixtures\Entity\Seedling;
use Sylament\Tests\Fixtures\Panels\Pages\HookedPage;
use Sylament\Tests\Fixtures\Panels\Resources\Pages\EditGarden;
use Sylament\Tests\Fixtures\Panels\Resources\RelationManagers\HookedSeedlingsRelationManager;
use Sylament\Tests\Fixtures\Schemas\HookLog;
use Symfony\Component\DomCrawler\Crawler;

describe('document', function (): void {
    it("renders the panel's hooks at every position of the document and the panel shell, the app-wide hook of a scope before the panel's", function (): void {
        $page = $this->visit('/render-hooks/hooked-page');
        $hooks = static fn (Crawler $scope): array => $scope->filter('[data-fixture-hook]')->each(static fn (Crawler $hook): string => (string) $hook->attr('data-fixture-hook'));

        expect($hooks($page))->toBe([
            'panels::head.start', 'panels::styles.before', 'panels::styles.after', 'panels::scripts.before', 'panels::scripts.after', 'panels::head.end',
            'panels::body.start', 'app-wide scoped', 'panel scoped',
            'panels::topbar.before', 'panels::topbar.after', 'panels::layout.start', 'panels::content.before', 'panels::content.start', 'panels::content.end', 'panels::content.after', 'panels::footer', 'panels::layout.end',
            'panels::body.end',
        ])
            ->and($hooks($page->filter('head')))->toHaveCount(6)
            ->and($hooks($page->filter('main')))->toBe(['panels::content.start', 'panels::content.end']);
    });

    it("renders the panel's hooks at every position of the simple shell", function (): void {
        $page = $this->visit('/render-hooks/hooked-simple-page');

        expect($page->filter('body [data-fixture-hook]')->each(static fn (Crawler $hook): string => (string) $hook->attr('data-fixture-hook')))->toBe([
            'panels::body.start', 'panels::simple-layout.start', 'panels::footer', 'panels::simple-layout.end', 'panels::body.end',
        ]);
    });

    it("leaves another panel's documents without the panel's hooks", function (): void {
        expect($this->visit('/panel-routing/settings')->filter('[data-fixture-hook]'))->toHaveCount(0);
    });
});

describe('live requests', function (): void {
    it("renders the panel's hook in a page's partial on a live re-render, and another panel's page without it", function (): void {
        $hooked = $this->createLiveComponent(HookedPage::class, ['panelId' => 'render-hooks'])->refresh()->render()->crawler();
        $elsewhere = $this->createLiveComponent(HookedPage::class, ['panelId' => 'panel-routing'])->refresh()->render()->crawler();

        expect($hooked)->toContainElement('p.fixture-panel-hook', 'render-hooks')
            ->and($elsewhere->filter('p.fixture-panel-hook'))->toHaveCount(0);
    });

    it("renders the panel's hook in a relation manager's cell on its own live request", function (): void {
        $garden = new Garden('Kitchen');
        $kale = new Seedling('Kale');
        $kale->garden = $garden;
        $this->seed($garden, $kale);

        $manager = $this->createLiveComponent(HookedSeedlingsRelationManager::class, ['ownerRecord' => (string) $garden->id, 'pageClass' => EditGarden::class, 'panelId' => 'render-hooks'])
            ->refresh()
            ->render()
            ->crawler();

        expect($manager)->toContainElement('p.fixture-panel-hook', 'render-hooks');
    });

    it("renders the panel's hook inside each action of a batch", function (): void {
        $this->createLiveComponent(HookedPage::class, ['panelId' => 'render-hooks'])->emit('fixture-batch');

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe([
            '<p class="fixture-panel-hook">render-hooks</p>',
            '<p class="fixture-panel-hook">render-hooks</p>',
        ]);
    });
});
