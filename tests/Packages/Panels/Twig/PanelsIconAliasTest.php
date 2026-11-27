<?php

declare(strict_types=1);

use Sylament\Panels\Twig\PanelsIconAlias;
use Sylament\Support\Icons\IconManager;
use Sylament\Tests\Fixtures\Support\Selectors as SupportSelectors;

it("swaps a theme switcher button's icon for one registered under Filament's panels constant, which names support's alias", function (): void {
    $this::getContainer()->get(IconManager::class)->register([
        PanelsIconAlias::THEME_SWITCHER_LIGHT_BUTTON => 'support:heart',
        PanelsIconAlias::THEME_SWITCHER_DARK_BUTTON => 'support:heart',
        PanelsIconAlias::THEME_SWITCHER_SYSTEM_BUTTON => 'support:heart',
    ]);

    $switcher = $this->renderTwigComponent('SylamentSupport:ThemeSwitcher')->crawler()->filter(SupportSelectors::THEME_SWITCHER);

    expect($switcher)->toContainElement('button[data-theme="light"] svg', 'Heart')
        ->and($switcher)->toContainElement('button[data-theme="dark"] svg', 'Heart')
        ->and($switcher)->toContainElement('button[data-theme="system"] svg', 'Heart');
});
