<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Panels\Enums\UserMenuPosition;
use Sylament\Panels\Panel;

it('puts the menu in the topbar, or in the sidebar of a panel without one, unless told where', function (): void {
    $panel = Panel::make();

    expect($panel->getUserMenuPosition())->toBe(UserMenuPosition::Topbar)
        ->and($panel->topbar(false)->getUserMenuPosition())->toBe(UserMenuPosition::Sidebar)
        ->and($panel->topbar()->userMenu(position: UserMenuPosition::Sidebar)->getUserMenuPosition())->toBe(UserMenuPosition::Sidebar)
        ->and($panel->userMenu(position: static fn(): UserMenuPosition => UserMenuPosition::Topbar)->getUserMenuPosition())->toBe(UserMenuPosition::Topbar);
});

it('puts the profile item first and the logout item last around the actions it is given, each under its own name', function (): void {
    $groups = Panel::make()->userMenuItems(['ledger' => Action::make('billing')->url('/billing')])->getUserMenuItemGroups();

    expect(array_map(array_keys(...), $groups))->toBe([['profile', 'billing', 'logout']])
        ->and($groups[0]['profile']->getSort())->toBe(-1)
        ->and($groups[0]['logout']->getSort())->toBe(PHP_INT_MAX);
});

it('reads a list of arrays as groups, the profile item opening the first and the logout item closing the last, and adds later items to the last group', function (): void {
    $panel = Panel::make()
        ->userMenuItems([[Action::make('billing')], [Action::make('help')]])
        ->userMenuItems([Action::make('status')]);

    expect($panel->hasMultipleUserMenuItemGroups())->toBeTrue()
        ->and(array_map(array_keys(...), $panel->getUserMenuItemGroups()))->toBe([['profile', 'billing'], ['help', 'status', 'logout']])
        ->and(Panel::make()->userMenuItems([Action::make('billing')])->hasMultipleUserMenuItemGroups())->toBeFalse();
});

it('lets the profile, account and logout keys restyle the default items, a closure receiving the default as $action', function (): void {
    $groups = Panel::make()->userMenuItems([
        'account' => static fn(Action $action): Action => $action->label('My account')->url('/me'),
        'logout' => static fn(Action $action): Action => $action->label('Leave'),
    ])->getUserMenuItemGroups();

    expect(array_keys($groups[0]))->toBe(['profile', 'logout'])
        ->and($groups[0]['profile']->getLabel())->toBe('My account')
        ->and($groups[0]['profile']->getUrl())->toBe('/me')
        ->and($groups[0]['logout']->getLabel())->toBe('Leave');
});

it('lists the visible items in the order of their sort, evaluating a closure for any other key', function (): void {
    $items = Panel::make()->userMenuItems([
        Action::make('late')->sort(9),
        Action::make('hidden')->visible(false),
        'early' => static fn(): Action => Action::make('early')->sort(-5),
    ])->getUserMenuItems();

    expect(array_keys($items))->toBe(['early', 'profile', 'late']);
});

it('refuses an item that is neither an action nor a closure, as in a list that mixes items and groups', function (): void {
    Panel::make()->userMenuItems([Action::make('billing'), [Action::make('help')]]);
})->throws(LogicException::class, 'The user menu item "1" is a array');

it('refuses a closure that returns no action', function (): void {
    Panel::make()->userMenuItems(['broken' => static fn(): ?Action => null])->getUserMenuItemGroups();
})->throws(LogicException::class, 'The user menu item "broken" is no');

it('falls back to the default item when a closure of a default key returns null', function (): void {
    $groups = Panel::make()->userMenuItems(['logout' => static fn(): ?Action => null])->getUserMenuItemGroups();

    expect($groups[0]['logout']->getLabel())->toBe('Sign out');
});

it("refuses a logout item that could not post the firewall's logout form, naming the restriction", function (Closure $make): void {
    Panel::make()->userMenuItems($make())->getUserMenuItemGroups();
})->throws(LogicException::class, 'The user menu item "logout" posts the firewall\'s logout form')->with([
    'a button' => [static fn(): array => ['logout' => static fn(Action $action): Action => $action->button()]],
    'a link' => [static fn(): array => ['logout' => static fn(Action $action): Action => $action->link()]],
    'an icon button' => [static fn(): array => ['logout' => static fn(Action $action): Action => $action->iconButton()]],
    'the grouped look' => [static fn(): array => ['logout' => static fn(Action $action): Action => $action->grouped()]],
    'a URL of its own' => [static fn(): array => ['logout' => static fn(Action $action): Action => $action->url('/goodbye')]],
    'a confirmation' => [static fn(): array => ['logout' => static fn(Action $action): Action => $action->requiresConfirmation()]],
    'an action of its own' => [static fn(): array => ['logout' => static fn(Action $action): Action => $action->action(static fn(): null => null)]],
    'an action registered in its place' => [static fn(): array => [Action::make('logout')->label('Leave')]],
]);
