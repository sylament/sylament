<?php

declare(strict_types=1);

use Sylament\Panels\Navigation\NavigationGroup;
use Sylament\Panels\Navigation\NavigationItem;
use Sylament\Panels\Panel;
use Sylament\Tests\Fixtures\Panels\Selectors;
use Sylament\Tests\Fixtures\Support\Selectors as SupportSelectors;
use Twig\Error\RuntimeError;

it('draws the navigation in the topbar, a labelled group as a dropdown of its items and a loose item as a link, and keeps the sidebar as the drawer with no collapse', function (): void {
    $panel = Panel::make()->id('panel-top-shell')->topNavigation()->sidebarCollapsibleOnDesktop()
        ->navigationGroups([NavigationGroup::make('Content')->icon('support:star')->extraTopbarAttributes(['data-group' => 'content'])])
        ->navigationItems([
            NavigationItem::make('Articles')->group('Content')->icon('support:heart')->badge('3')->url('/articles'),
            NavigationItem::make('Inbox')->icon('support:heart')->badge('2', color: 'danger')->url('/inbox'),
        ]);

    $shell = $this->renderTwigComponent('SylamentPanels:Layout', ['panel' => $panel])->crawler();
    $topNavigation = Selectors::TOPBAR . ' ul.sy-pa-topbar-nav-groups';
    $dropdown = $topNavigation . ' li[data-group="content"] ' . SupportSelectors::DROPDOWN . '[data-sylament--support--dropdown-placement-value="bottom-start"]' . SupportSelectors::TELEPORTED_DROPDOWN;

    expect($shell->filter('.sy-pa-body')->matches('.sy-pa-body-has-top-navigation:not(.sy-pa-body-has-sidebar-collapsible-on-desktop)'))->toBeTrue()
        ->and($shell)->toContainButtons($dropdown . ' ' . SupportSelectors::DROPDOWN_TRIGGER . ' button', ['Star Content chevron-down-20-solid'])
        ->toContainElement($dropdown . ' a' . SupportSelectors::DROPDOWN_ITEM . '[href="/articles"]', 'Articles 3')
        ->toContainElement($topNavigation . ' a[href="/inbox"]', 'Heart Inbox 2')
        ->toContainElement($topNavigation . ' a[href="/inbox"] ' . SupportSelectors::BADGE . SupportSelectors::color('danger'), '2')
        ->toContainElement(Selectors::navigationGroup('Content') . ' .sy-pa-sidebar-item a[href="/articles"]', 'Articles 3')
        ->and($shell->filter($dropdown . ' ' . SupportSelectors::DROPDOWN_ITEM . ' svg')->count())->toBe(0)
        ->and($shell->filter('button[data-action~="sylament--panels--sidebar#collapse"], ' . SupportSelectors::DROPDOWN . ' ' . SupportSelectors::DROPDOWN_HEADER)->count())->toBe(0);
});

it('refuses top navigation on a panel without a topbar, naming both setters', function (): void {
    expect(fn (): mixed => $this->renderTwigComponent('SylamentPanels:Layout', ['panel' => Panel::make()->id('panel-top-topless')->topNavigation()->topbar(false)]))
        ->toThrow(RuntimeError::class, 'The panel [panel-top-topless] turns on top navigation and turns off its topbar');
});
