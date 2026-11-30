<?php

declare(strict_types=1);

use Sylament\Panels\Navigation\NavigationGroup;
use Sylament\Panels\Navigation\NavigationItem;
use Sylament\Tests\Fixtures\Panels\Navigation\MessageShelf;
use Sylament\Tests\Fixtures\Panels\Navigation\PlainShelf;
use Sylament\Tests\Fixtures\Panels\Navigation\ShelfGroup;
use Sylament\Tests\Fixtures\Panels\Selectors;
use Sylament\Tests\Fixtures\Support\Selectors as SupportSelectors;
use Symfony\Component\DomCrawler\Crawler;

it('renders collapsed only while it can collapse, and keeps its toggle when it starts expanded', function (): void {
    $fixed = $this->renderTwigComponent('SylamentPanels:SidebarGroup', [
        'group' => NavigationGroup::make('Fixed')->collapsible(false)->collapsed()->items([NavigationItem::make('Outline')->url('/outline')]),
    ])->crawler()->filter(Selectors::NAVIGATION_GROUP);
    $open = $this->renderTwigComponent('SylamentPanels:SidebarGroup', [
        'group' => NavigationGroup::make('Open')->collapsed(false)->items([NavigationItem::make('Outline')->url('/outline')]),
    ])->crawler()->filter(Selectors::NAVIGATION_GROUP);

    expect([$fixed->attr('data-group-label'), $fixed->matches(SupportSelectors::COLLAPSED), $fixed->filter(Selectors::NAVIGATION_GROUP_TOGGLE)->count()])->toBe(['Fixed', false, 0])
        ->and([$open->matches(SupportSelectors::COLLAPSED), $open->filter(Selectors::NAVIGATION_GROUP_TOGGLE)->attr('aria-expanded')])->toBe([false, 'true']);
});

it('collapses by the default the panel stamps on it, unless it names its own', function (): void {
    $toggles = fn (NavigationGroup $group): int => $this->renderTwigComponent('SylamentPanels:SidebarGroup', [
        'group' => $group->items([NavigationItem::make('Outline')->url('/outline')]),
    ])->crawler()->filter(Selectors::NAVIGATION_GROUP_TOGGLE)->count();

    expect([
        $toggles(NavigationGroup::make('Unstamped')),
        $toggles(NavigationGroup::make('Stamped')->collapsibleFallback(false)),
        $toggles(NavigationGroup::make('Own')->collapsibleFallback(false)->collapsible()),
    ])->toBe([1, 0, 1]);
});

it('lights up only for an active item it shows', function (): void {
    $lit = fn (array $items): bool => $this->renderTwigComponent('SylamentPanels:SidebarGroup', [
        'group' => NavigationGroup::make('Drafts')->items($items),
    ])->crawler()->filter(Selectors::NAVIGATION_GROUP)->matches(SupportSelectors::ACTIVE);

    expect($lit([
        NavigationItem::make('Concealed')->hidden()->activeWhen(fn (): bool => true)->url('/concealed'),
        NavigationItem::make('Outline')->url('/outline'),
    ]))->toBeFalse()
        ->and($lit([NavigationItem::make('Outline')->activeWhen(fn (): bool => true)->url('/outline')]))->toBeTrue();
});

it("takes an enum case's label, icon and collapsed state from the contracts the case implements, the case's own translation or its name otherwise", function (): void {
    $group = fn (UnitEnum $case): Crawler => $this->renderTwigComponent('SylamentPanels:SidebarGroup', [
        'group' => NavigationGroup::fromEnum($case)->items([NavigationItem::make('Outline')->url('/outline')]),
    ])->crawler()->filter(Selectors::NAVIGATION_GROUP);

    $books = $group(ShelfGroup::Books);
    $maps = $group(ShelfGroup::Maps);

    expect([$books->attr('data-group-label'), $books->filter(Selectors::NAVIGATION_GROUP_LABEL . ' svg')->text(), $books->filter(Selectors::NAVIGATION_GROUP_TOGGLE)->count()])->toBe(['Books (translated)', 'Star', 0])
        ->and([$maps->filter(Selectors::NAVIGATION_GROUP_LABEL . ' em')->text(), $maps->matches(SupportSelectors::COLLAPSED), $maps->filter(Selectors::NAVIGATION_GROUP_TOGGLE)->attr('aria-expanded')])->toBe(['Maps', true, 'false'])
        ->and($group(MessageShelf::Periodicals)->attr('data-group-label'))->toBe('Periodicals (translated)')
        ->and($group(PlainShelf::Novels)->attr('data-group-label'))->toBe('Novels');
});
