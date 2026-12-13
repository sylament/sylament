<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Actions\ActionGroup;
use Sylament\Notifications\Notification;
use Sylament\Tests\Fixtures\Actions\Selectors as ActionsSelectors;
use Sylament\Tests\Fixtures\Notifications\Selectors;
use Sylament\Tests\Fixtures\Support\Selectors as SupportSelectors;

it('renders its actions and groups as small links in the actions row, unless one chose its own look', function (): void {
    $toast = $this->renderViewComponent(Notification::make()->title('Saved')->actions([
        Action::make('view')->url('/articles/1'),
        ActionGroup::make([Action::make('share')->url('/articles/1/share')])->label('More'),
        Action::make('undo')->button(),
    ]));

    expect($toast)
        ->toContainButtons(Selectors::ACTIONS . ' ' . SupportSelectors::SMALL_LINK, ['View', 'More'])
        ->toContainButtons(Selectors::ACTIONS . ' ' . SupportSelectors::BUTTON, ['Undo']);
});

it("teleports a group's dropdown out of the toast unless the group says otherwise, also once sent", function (): void {
    $this->startSessionRequest();

    Notification::make()->title('Saved')->actions([ActionGroup::make([Action::make('share')->url('/share')])])->send();
    $teleported = $this->renderTwigComponent('SylamentNotifications:Notifications')->crawler();

    Notification::make()->title('Saved')->actions([ActionGroup::make([Action::make('share')->url('/share')])->dropdownTeleport(false)])->send();
    $kept = $this->renderTwigComponent('SylamentNotifications:Notifications')->crawler();

    expect($teleported)->toContainElement(Selectors::ACTIONS . ' ' . SupportSelectors::TELEPORTED_DROPDOWN)
        ->and($kept)->toContainElement(Selectors::ACTIONS . ' ' . SupportSelectors::KEPT_DROPDOWN);
});

it("closes the toast from an action that closes, through the toast's own click handler", function (): void {
    $toast = $this->renderViewComponent(Notification::make()->title('Saved')->actions([
        Action::make('undo')->dispatch('undo')->close(),
    ]));

    expect($toast)
        ->toContainElement(Selectors::TOAST_HANDLING_ACTION_CLICKS)
        ->toContainElement(Selectors::ACTIONS . ' ' . ActionsSelectors::CLOSE_MARKER, 'Undo');
});

it('draws only its visible actions, and no group left with nothing to show', function (): void {
    $toast = $this->renderViewComponent(Notification::make()->title('Saved')->actions([
        Action::make('secret')->label('Secret')->url('/secret')->hidden(),
        Action::make('view')->label('View')->url('/view'),
        Action::make('later')->label('Later')->url('/later')->visible(fn(): bool => false),
        ActionGroup::make([Action::make('hush')->label('Hush')->url('/hush')->hidden()])->label('Empty'),
        ActionGroup::make([
            Action::make('share')->label('Share')->url('/share'),
            Action::make('muted')->label('Muted')->url('/muted')->hidden(),
        ])->label('More'),
    ]));

    expect($toast)
        ->toContainButtons(Selectors::ACTIONS . ' ' . SupportSelectors::SMALL_LINK, ['View', 'More'])
        ->not->toContainElement('a[href="/secret"]')
        ->not->toContainElement('a[href="/later"]')
        ->not->toContainElement('a[href="/hush"]')
        ->not->toContainElement('a[href="/muted"]');
});
