<?php

declare(strict_types=1);

use Sylament\Panels\Navigation\NavigationGroup;
use Sylament\Panels\Navigation\NavigationItem;
use Sylament\Tests\Fixtures\Panels\Selectors;
use Sylament\Tests\Fixtures\Support\Selectors as SupportSelectors;
use Symfony\Component\DomCrawler\Crawler;
use Twig\Markup;

it("marks the item of the page shown as the current page in its active icon, every other item linking plainly under its own", function (): void {
    $shelf = fn(string $uri): Crawler => $this->visit($uri)->filter(Selectors::NAVIGATION . ' a[href="/shell/shelf"]');

    $current = $shelf('/shell/shelf');
    $other = $shelf('/shell/settings');

    expect([$current->filter(Selectors::NAVIGATION_ITEM_LABEL)->text(), $current->attr('aria-current'), $current->closest('li')?->matches(SupportSelectors::ACTIVE), $current->filter('svg')->text()])
        ->toBe(['Active Icon Shelf Page', 'page', true, 'Heart'])
        ->and([$other->filter(Selectors::NAVIGATION_ITEM_LABEL)->text(), $other->attr('aria-current'), $other->closest('li')?->matches(SupportSelectors::ACTIVE), $other->filter('svg')->text()])
        ->toBe(['Active Icon Shelf Page', null, false, 'Star']);
});

it('draws its icon while active when it has no active icon of its own', function (): void {
    $item = NavigationItem::make('Today')->icon('support:star')->activeWhen(fn(): bool => true)->url('/today');

    expect($this->renderTwigComponent('SylamentPanels:SidebarItem', ['item' => $item])->crawler()->filter('a[aria-current="page"] svg')->text())->toBe('Star');
});

it('opens an item set to a new tab in one', function (): void {
    $page = $this->visit('/shell/shelf');

    expect($page->filter(Selectors::NAVIGATION . ' a[href="https://example.com/handbook"]')->attr('target'))->toBe('_blank')
        ->and($page->filter(Selectors::NAVIGATION . ' a[href="/inbox"]')->attr('target'))->toBeNull();
});

it('shows a badge it is given, 0 included, in its colour or primary, and none on an item without one', function (): void {
    $page = $this->visit('/shell/shelf');
    $badge = fn(string $href, string $color): Crawler => $page->filter(Selectors::NAVIGATION . " a[href=\"{$href}\"] " . SupportSelectors::BADGE . SupportSelectors::color($color) . ' ' . SupportSelectors::BADGE_LABEL);

    expect($badge('/inbox', 'primary')->text())->toBe('0')
        ->and($badge('/alerts', 'danger')->text())->toBe('3')
        ->and($page->filter(Selectors::NAVIGATION . ' a[href="/shell/settings"]')->count())->toBe(1)
        ->and($page->filter(Selectors::NAVIGATION . ' a[href="/shell/settings"] ' . SupportSelectors::BADGE)->count())->toBe(0);
});

it('lists its child items while it has no link, is the page shown or holds it, marking itself as holding it rather than current', function (): void {
    $children = fn(): array => [
        NavigationItem::make('Novels')->sort(2)->url('/novels'),
        NavigationItem::make('Poems')->sort(1)->url('/poems')->activeWhen(fn(): bool => false),
    ];
    $render = fn(NavigationItem $item, ?array $childItems = null): Crawler => $this->renderTwigComponent('SylamentPanels:SidebarItem', ['item' => $item->icon('support:star')->childItems($childItems ?? $children())])->crawler();

    $linkless = $render(NavigationItem::make('Shelves'));
    $linked = $render(NavigationItem::make('Shelves')->url('/shelves'));
    $current = $render(NavigationItem::make('Shelves')->url('/shelves')->activeWhen(fn(): bool => true));
    $holding = $render(NavigationItem::make('Shelves')->url('/shelves')->activeWhen(fn(): bool => true), [NavigationItem::make('Novels')->url('/novels')->activeWhen(fn(): bool => true)]);

    expect($linkless->filter(Selectors::NAVIGATION_CHILD_ITEMS . ' ' . Selectors::NAVIGATION_ITEM_LABEL)->each(fn(Crawler $label): string => $label->text()))->toBe(['Novels', 'Poems'])
        ->and($linked->filter(Selectors::NAVIGATION_CHILD_ITEMS))->toHaveCount(0)
        ->and($current->filter(Selectors::NAVIGATION_CHILD_ITEMS . ' a')->count())->toBe(2)
        ->and($holding->filter('a[aria-current="page"]')->each(fn(Crawler $link): ?string => $link->attr('href')))->toBe(['/novels'])
        ->and($holding->filter(Selectors::NAVIGATION_ITEM_WITH_ACTIVE_CHILD . ' a')->first()->attr('href'))->toBe('/shelves');
});

it("draws Filament's grouped dot for each child, and a child's own icon beside it only in a sidebar that collapses to the rail", function (): void {
    $children = fn(bool $sidebarCollapsible): array => $this->renderTwigComponent('SylamentPanels:SidebarGroup', [
        'group' => NavigationGroup::make('Library')->items([
            NavigationItem::make('Shelves')->icon('support:star')->childItems([
                NavigationItem::make('Novels')->icon('support:heart')->url('/novels'),
                NavigationItem::make('Poems')->url('/poems'),
            ]),
        ]),
        'sidebarCollapsible' => $sidebarCollapsible,
    ])->crawler()->filter(Selectors::NAVIGATION_CHILD_ITEMS . ' li')->each(fn(Crawler $child): array => [
        $child->filter(Selectors::NAVIGATION_ITEM_LABEL)->text(),
        $child->filter('svg')->each(fn(Crawler $icon): string => $icon->text()),
        $child->filter(Selectors::NAVIGATION_ITEM_GROUPED_DOT)->count(),
    ]);

    expect($children(false))->toBe([['Novels', [], 1], ['Poems', [], 1]])
        ->and($children(true))->toBe([['Novels', ['Heart'], 1], ['Poems', [], 1]]);
});

it("draws the grouped dot's connector line above every child but the first and below every child but the last", function (): void {
    $lines = $this->renderTwigComponent('SylamentPanels:SidebarGroup', [
        'group' => NavigationGroup::make('Library')->items([
            NavigationItem::make('Shelves')->icon('support:star')->childItems([
                NavigationItem::make('Novels')->url('/novels'),
                NavigationItem::make('Poems')->url('/poems'),
                NavigationItem::make('Essays')->url('/essays'),
            ]),
        ]),
    ])->crawler()->filter(Selectors::NAVIGATION_CHILD_ITEMS . ' li')->each(fn(Crawler $child): array => [
        $child->filter(Selectors::NAVIGATION_ITEM_GROUPED_DOT . '-part-not-first')->count(),
        $child->filter(Selectors::NAVIGATION_ITEM_GROUPED_DOT . '-part-not-last')->count(),
    ]);

    expect($lines)->toBe([[0, 1], [1, 1], [1, 0]]);
});

it("titles its badge with its tooltip, handed the badge, as plain text, and carries its own attributes on its entry", function (): void {
    $item = fn(mixed $tooltip): NavigationItem => NavigationItem::make('Inbox')->url('/inbox')->badge('12')->badgeTooltip($tooltip)->extraAttributes(['class' => 'inbox', 'data-inbox' => 'on']);
    $render = fn(NavigationItem $item): Crawler => $this->renderTwigComponent('SylamentPanels:SidebarItem', ['item' => $item])->crawler();

    $closure = $render($item(fn(?string $badge): string => "{$badge} unread"));

    expect($closure->filter(SupportSelectors::BADGE)->attr('title'))->toBe('12 unread')
        ->and($render($item(new Markup('<b>Unread</b> mail', 'UTF-8')))->filter(SupportSelectors::BADGE)->attr('title'))->toBe('Unread mail')
        ->and($render($item(null))->filter(SupportSelectors::BADGE)->attr('title'))->toBeNull()
        ->and([$closure->filter('li')->attr('data-inbox'), $closure->filter('li')->matches('.sy-pa-sidebar-item.inbox')])->toBe(['on', true]);
});
