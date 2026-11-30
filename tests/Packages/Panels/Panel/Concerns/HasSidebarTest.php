<?php

declare(strict_types=1);

use Sylament\Panels\Navigation\NavigationGroup;
use Sylament\Panels\Navigation\NavigationItem;
use Sylament\Panels\Panel;
use Sylament\Tests\Fixtures\Panels\Selectors;
use Sylament\Tests\Fixtures\Support\Selectors as SupportSelectors;
use Symfony\Component\DomCrawler\Crawler;

it('lets every navigation group collapse unless the panel turns collapsible groups off', function (): void {
    $collapsible = $this->visit('/panel-routing');
    $flat = $this->visit('/panel-branded');

    expect($collapsible->filter(Selectors::navigationGroup('Help') . ' ' . Selectors::NAVIGATION_GROUP_TOGGLE)->count())->toBe(1)
        ->and($flat->filter(Selectors::navigationGroup('Reports'))->count())->toBe(1)
        ->and($flat->filter(Selectors::NAVIGATION . ' ' . Selectors::NAVIGATION_GROUP_TOGGLE)->count())->toBe(0);
});

it("sets the sidebar's width and its collapsed width on the document's root, Sylament's 18rem and Filament's 4.5rem unless the panel names them", function (): void {
    expect($this->visit('/panel-appearance')->filter('head style')->last()->text())->toContain('--sy-sidebar-width: 20rem;', '--sy-sidebar-collapsed-width: 5rem;')
        ->and($this->visit('/panel-compact')->filter('head style')->last()->text())->toContain('--sy-sidebar-width: 18rem;', '--sy-sidebar-collapsed-width: 4.5rem;');
});

it('collapses to an icon rail behind a collapse and an expand button, a group with an icon opening its items from a dropdown that heads them with its label', function (): void {
    $panel = Panel::make()->id('panel-rail-shell')->sidebarCollapsibleOnDesktop()
        ->navigationGroups([NavigationGroup::make('Content')->icon('support:star')])
        ->navigationItems([
            NavigationItem::make('Articles')->group('Content')->icon('support:heart')->badge('3', color: 'danger')->badgeTooltip('Drafts')->url('/articles'),
            NavigationItem::make('Inbox')->url('/inbox'),
        ]);

    $shell = $this->renderTwigComponent('SylamentPanels:Layout', ['panel' => $panel])->crawler();
    $dropdown = Selectors::navigationGroup('Content') . ' ' . SupportSelectors::DROPDOWN . '[data-sylament--support--dropdown-placement-value="right-start"]' . SupportSelectors::TELEPORTED_DROPDOWN;

    expect($shell->filter('.sy-pa-body')->matches('.sy-pa-body-has-sidebar-collapsible-on-desktop'))->toBeTrue()
        ->and($shell)->toContainButtons(Selectors::TOPBAR . ' button[aria-controls="' . Selectors::SIDEBAR_ID . '"][data-action~="sylament--panels--sidebar#expand"], ' . Selectors::TOPBAR . ' button[aria-controls="' . Selectors::SIDEBAR_ID . '"][data-action~="sylament--panels--sidebar#collapse"]', ['Expand sidebar', 'Collapse sidebar'])
        ->toContainButtons($dropdown . ' ' . SupportSelectors::DROPDOWN_TRIGGER . ' button[title="Content"]', ['Content'])
        ->toContainElement($dropdown . ' ' . SupportSelectors::DROPDOWN_HEADER, 'Content')
        ->toContainElement($dropdown . ' a' . SupportSelectors::DROPDOWN_ITEM . '[href="/articles"]', 'Articles 3')
        ->toContainElement($dropdown . ' ' . SupportSelectors::DROPDOWN_ITEM . ' ' . SupportSelectors::BADGE . SupportSelectors::color('danger') . '[title="Drafts"]', '3')
        ->and($shell->filter(Selectors::navigationGroup('Content') . ' .sy-pa-sidebar-item svg, ' . $dropdown . ' ' . SupportSelectors::DROPDOWN_ITEM . ' svg')->count())->toBe(0)
        ->and($shell->filter(Selectors::UNGROUPED_NAVIGATION_GROUP . ' ' . SupportSelectors::DROPDOWN)->count())->toBe(0);
});

it('collapses away entirely behind a collapse button and an expand button where the drawer toggle sits, and keeps the rail when a panel asks for both', function (): void {
    $render = fn (Panel $panel): Crawler => $this->renderTwigComponent('SylamentPanels:Layout', ['panel' => $panel->navigationItems([NavigationItem::make('Inbox')->url('/inbox')])])->crawler();
    $fully = $render(Panel::make()->id('panel-fully-shell')->sidebarFullyCollapsibleOnDesktop());
    $both = $render(Panel::make()->id('panel-both-shell')->sidebarCollapsibleOnDesktop()->sidebarFullyCollapsibleOnDesktop());
    $buttons = Selectors::TOPBAR . ' button[data-action~="sylament--panels--sidebar#expand"], ' . Selectors::TOPBAR . ' button[data-action~="sylament--panels--sidebar#collapse"]';
    $classes = fn (Crawler $shell): array => array_values(array_filter(explode(' ', (string) $shell->filter('.sy-pa-body')->attr('class')), static fn (string $class): bool => str_contains($class, 'collapsible')));

    expect($fully)->toContainButtons($buttons, ['Expand sidebar', 'Collapse sidebar'])
        ->and($fully->filter(Selectors::TOPBAR . ' .sy-pa-topbar-start button[data-action~="sylament--panels--sidebar#expand"]')->count())->toBe(0)
        ->and($classes($fully))->toBe(['sy-pa-body-has-sidebar-fully-collapsible-on-desktop'])
        ->and($classes($both))->toBe(['sy-pa-body-has-sidebar-collapsible-on-desktop']);
});
