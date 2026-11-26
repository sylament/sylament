<?php

declare(strict_types=1);

it("hands a partial the panel the page renders in, and nothing outside a panel", function (): void {
    $outside = $this::getContainer()->get('twig')->createTemplate("{{ sy_current_panel() is null ? 'none' : 'a panel' }}")->render();

    expect($this->visit('/render-hooks/hooked-page'))->toContainElement('p.fixture-current-panel', 'render-hooks')
        ->and($outside)->toBe('none');
});
