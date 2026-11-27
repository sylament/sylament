<?php

declare(strict_types=1);

use Sylament\Tests\Fixtures\Panels\Selectors;
use Sylament\Tests\Fixtures\Support\Selectors as SupportSelectors;

it('opens a dropdown at the bottom end from a user icon button, holding the theme switcher', function (): void {
    $menu = $this->renderTwigComponent('SylamentPanels:UserMenu')->crawler()->filter(SupportSelectors::DROPDOWN . SupportSelectors::dropdownValue('placement', 'bottom-end'));

    expect($menu->filter(SupportSelectors::DROPDOWN_TRIGGER . ' ' . Selectors::USER_MENU_TRIGGER . ' svg')->text())->toBe('user-circle')
        ->and($menu->filter(SupportSelectors::DROPDOWN_PANEL . ' ' . Selectors::THEME_SWITCHER)->count())->toBe(1);
});

it("renders an application's override of its trigger block in the dropdown's trigger", function (): void {
    $this::bootKernel(['environment' => 'template_overrides']);

    $trigger = $this->renderTwigComponent('SylamentPanels:UserMenu')->crawler()->filter(SupportSelectors::DROPDOWN_TRIGGER);

    expect($trigger)->toContainElement('.fixture-user-menu-trigger-override', 'Signed in')
        ->and($trigger->filter(Selectors::USER_MENU_TRIGGER))->toHaveCount(1);
});
