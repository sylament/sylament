<?php

declare(strict_types=1);

use Sylament\Panels\Enums\UserMenuPosition;
use Sylament\Panels\Navigation\NavigationItem;
use Sylament\Panels\Panel;

it('puts the menu in the topbar, or in the sidebar of a panel without one, unless told where', function (): void {
    $panel = Panel::make();

    expect($panel->getUserMenuPosition())->toBe(UserMenuPosition::Topbar)
        ->and($panel->topbar(false)->getUserMenuPosition())->toBe(UserMenuPosition::Sidebar)
        ->and($panel->topbar()->userMenu(position: UserMenuPosition::Sidebar)->getUserMenuPosition())->toBe(UserMenuPosition::Sidebar)
        ->and($panel->userMenu(position: static fn(): UserMenuPosition => UserMenuPosition::Topbar)->getUserMenuPosition())->toBe(UserMenuPosition::Topbar);
});

it('offers the profile item first and the logout item last around the items it is given', function (): void {
    $panel = Panel::make()->userMenuItems(['billing' => NavigationItem::make('Billing')->url('/billing')->sort(3)]);
    $items = $panel->getUserMenuItems();

    expect(array_keys($items))->toBe(['profile', 'billing', 'logout'])
        ->and($items['profile']->getUrl())->toBeNull()
        ->and($items['profile']->getIcon())->toBe('heroicons:user-circle')
        ->and($items['billing']->getUrl())->toBe('/billing');
});

it('lets the profile, account and logout keys replace the defaults, a closure receiving the default as $action or $item', function (): void {
    $panel = Panel::make()->userMenuItems([
        'account' => static fn(NavigationItem $item): NavigationItem => $item->label('My account')->url('/me'),
        'logout' => static fn(NavigationItem $action): NavigationItem => $action->label('Leave'),
    ]);
    $items = $panel->getUserMenuItems();

    expect(array_keys($items))->toBe(['profile', 'logout'])
        ->and($items['profile']->getLabel())->toBe('My account')
        ->and($items['profile']->getUrl())->toBe('/me')
        ->and($items['logout']->getLabel())->toBe('Leave');
});

it('drops an item that is not visible, and evaluates a closure for any other key', function (): void {
    $panel = Panel::make()->userMenuItems([
        'hidden' => NavigationItem::make('Hidden')->visible(false),
        'lazy' => static fn(): NavigationItem => NavigationItem::make('Lazy'),
    ]);

    expect(array_keys($panel->getUserMenuItems()))->toBe(['profile', 'lazy', 'logout']);
});

it('refuses a closure that returns no item', function (): void {
    Panel::make()->userMenuItems(['broken' => static fn(): ?NavigationItem => null])->getUserMenuItems();
})->throws(LogicException::class);

it('falls back to the default item when a closure of a default key returns null', function (): void {
    $items = Panel::make()->userMenuItems(['logout' => static fn(): ?NavigationItem => null])->getUserMenuItems();

    expect($items['logout']->getLabel())->toBe('Sign out');
});
