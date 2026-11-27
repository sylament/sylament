<?php

declare(strict_types=1);

use Sylament\Support\Enums\Alignment;
use Sylament\Tests\Fixtures\Panels\RenderHooksPanelProvider;
use Sylament\Tests\Fixtures\Panels\ScopedRenderHooks;
use Sylament\Tests\Fixtures\Panels\Selectors;
use Sylament\Tests\Fixtures\Support\Selectors as SupportSelectors;
use Symfony\Component\DomCrawler\Crawler;

it('aligns the actions row inside its container, the alignment class on the row alone', function (Alignment|string $alignment): void {
    $header = $this->renderTwigComponent('SylamentPanels:Header', ['heading' => 'Orders', 'actionsAlignment' => $alignment], blocks: ['actions' => '<button type="button">Export</button>'])->crawler();

    expect($header->filter(Selectors::HEADER_ACTIONS_CONTAINER . ' ' . Selectors::HEADER_ACTIONS . SupportSelectors::align('end'))->text())->toBe('Export')
        ->and($header->filter(Selectors::HEADER_ACTIONS_CONTAINER . SupportSelectors::NO_ALIGN))->toHaveCount(1);
})->with([
    'an alignment' => [Alignment::End],
    'its value' => ['end'],
]);

it('leaves an unaligned actions row without an alignment class', function (): void {
    $header = $this->renderTwigComponent('SylamentPanels:Header', ['heading' => 'Orders'], blocks: ['actions' => '<button type="button">Export</button>'])->crawler();

    expect($header->filter(Selectors::HEADER_ACTIONS . SupportSelectors::NO_ALIGN)->text())->toBe('Export');
});

it('marks a header with breadcrumbs, and renders no actions container without actions', function (): void {
    $header = $this->renderTwigComponent('SylamentPanels:Header', ['breadcrumbs' => ['/orders' => 'Orders', 'List']])->crawler();

    expect($header->filter(Selectors::HEADER_WITH_BREADCRUMBS . ' ' . SupportSelectors::BREADCRUMB)->each(fn ($crumb): string => $crumb->text()))->toBe(['Orders', 'List'])
        ->and($header->filter(Selectors::HEADER_ACTIONS_CONTAINER))->toHaveCount(0);
});

it('renders no headings wrapper with nothing to head, and no mark without breadcrumbs', function (): void {
    $header = $this->renderTwigComponent('SylamentPanels:Header', blocks: ['actions' => '<button type="button">Export</button>'])->crawler();

    expect($header->filter(Selectors::HEADER_ACTIONS)->text())->toBe('Export')
        ->and($header->filter('.sy-pa-header-headings'))->toHaveCount(0)
        ->and($header->filter(Selectors::HEADER_WITH_BREADCRUMBS))->toHaveCount(0);
});

it("renders an application's override of its heading block beside the heading, only when there is one", function (): void {
    $this::bootKernel(['environment' => 'template_overrides']);

    $headed = $this->renderTwigComponent('SylamentPanels:Header', ['heading' => 'Orders'])->crawler();
    $unheaded = $this->renderTwigComponent('SylamentPanels:Header', ['subheading' => 'Every order'])->crawler();

    expect($headed->filter('.sy-pa-header-headings > *')->each(static fn (Crawler $element): string => $element->text()))->toBe(['Orders', 'Updated daily.'])
        ->and($unheaded->filter('.fixture-heading-override'))->toHaveCount(0);
});

it("renders Filament's positions around the heading and the actions with the scopes it is handed, a hook alone opening their containers", function (): void {
    $scoped = $this->renderTwigComponent('SylamentPanels:Header', ['renderHookScopes' => [ScopedRenderHooks::HEADER_SCOPE]])->crawler();
    $unscoped = $this->renderTwigComponent('SylamentPanels:Header')->crawler();

    expect(RenderHooksPanelProvider::markers($scoped->filter('.sy-pa-header-headings')))->toBe(['panels::page.header.heading.before', 'panels::page.header.heading.after'])
        ->and(RenderHooksPanelProvider::markers($scoped->filter(Selectors::HEADER_ACTIONS_CONTAINER)))->toBe(['panels::page.header.actions.before', 'panels::page.header.actions.after'])
        ->and($scoped->filter(Selectors::HEADER_ACTIONS))->toHaveCount(0)
        ->and($unscoped->filter('.sy-pa-header-headings, ' . Selectors::HEADER_ACTIONS_CONTAINER))->toHaveCount(0);
});

it('renders the positions around the heading between the breadcrumbs and the subheading, and those around the actions around their row', function (): void {
    $header = $this->renderTwigComponent('SylamentPanels:Header', ['breadcrumbs' => ['Orders'], 'heading' => 'Orders', 'subheading' => 'Every order', 'renderHookScopes' => [ScopedRenderHooks::HEADER_SCOPE]], blocks: ['actions' => '<button type="button">Export</button>'])->crawler();
    $regions = [SupportSelectors::BREADCRUMBS => 'breadcrumbs', Selectors::PAGE_HEADING => 'heading', 'p.sy-pa-header-subheading' => 'subheading', Selectors::HEADER_ACTIONS => 'actions'];

    expect($header->filter('[data-fixture-hook], ' . implode(', ', array_keys($regions)))->each(static fn (Crawler $node): string => $node->attr('data-fixture-hook') ?? (string) array_find($regions, static fn (string $region, string $selector): bool => $node->matches($selector))))
        ->toBe(['breadcrumbs', 'panels::page.header.heading.before', 'heading', 'panels::page.header.heading.after', 'subheading', 'panels::page.header.actions.before', 'actions', 'panels::page.header.actions.after']);
});
