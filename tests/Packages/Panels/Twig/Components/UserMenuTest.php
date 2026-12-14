<?php

declare(strict_types=1);

use Sylament\Tests\Fixtures\Panels\RenderHooksPanelProvider;
use Sylament\Tests\Fixtures\Panels\Selectors;
use Sylament\Tests\Fixtures\Support\Selectors as SupportSelectors;

it('opens a dropdown at the bottom end from a user icon button, holding the theme switcher', function (): void {
    $menu = $this->renderTwigComponent('SylamentPanels:UserMenu')->crawler()->filter(SupportSelectors::DROPDOWN . SupportSelectors::dropdownValue('placement', 'bottom-end'));

    expect($menu->filter(SupportSelectors::DROPDOWN_TRIGGER . ' ' . Selectors::USER_MENU_TRIGGER . ' svg')->text())->toBe('user-circle')
        ->and($menu->filter(SupportSelectors::DROPDOWN_PANEL . ' ' . SupportSelectors::THEME_SWITCHER)->count())->toBe(1);
});

it("renders an application's override of its trigger block in the dropdown's trigger", function (): void {
    $this::bootKernel(['environment' => 'template_overrides']);

    $trigger = $this->renderTwigComponent('SylamentPanels:UserMenu')->crawler()->filter(SupportSelectors::DROPDOWN_TRIGGER);

    expect($trigger)->toContainElement('.fixture-user-menu-trigger-override', 'Signed in')
        ->and($trigger->filter(Selectors::USER_MENU_TRIGGER))->toHaveCount(1);
});

it("renders Filament's user-menu positions around its dropdown, in the topbar and in the simple shell's strip", function (): void {
    $around = fn(string $uri): array => RenderHooksPanelProvider::markersAround($this->visit($uri)->filter('body'), Selectors::USER_MENU_TRIGGER, '[data-fixture-hook^="panels::user-menu"]');

    expect($around('/render-hooks/hooked-page'))->toBe(['panels::user-menu.before', Selectors::USER_MENU_TRIGGER, 'panels::user-menu.after'])
        ->and($around('/render-hooks/hooked-simple-page'))->toBe(['panels::user-menu.before', Selectors::USER_MENU_TRIGGER, 'panels::user-menu.after']);
});

it("forwards the caller's class to its dropdown beside its own", function (): void {
    $menu = $this->renderTwigComponent('SylamentPanels:UserMenu', ['class' => 'caller-class'])->crawler();

    expect($menu->filter('.caller-class'))->toHaveCount(1)
        ->and($menu->filter(SupportSelectors::DROPDOWN . '.sy-pa-user-menu.caller-class'))->toHaveCount(1);
});
