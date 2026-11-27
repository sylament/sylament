<?php

declare(strict_types=1);

use Sylament\Tests\Fixtures\Panels\Selectors;

it('lets every navigation group collapse unless the panel turns collapsible groups off', function (): void {
    $collapsible = $this->visit('/panel-routing');
    $flat = $this->visit('/panel-branded');

    expect($collapsible->filter(Selectors::navigationGroup('Help') . ' ' . Selectors::NAVIGATION_GROUP_TOGGLE)->count())->toBe(1)
        ->and($flat->filter(Selectors::navigationGroup('Reports'))->count())->toBe(1)
        ->and($flat->filter(Selectors::NAVIGATION . ' ' . Selectors::NAVIGATION_GROUP_TOGGLE)->count())->toBe(0);
});

it("sets the sidebar width on the document's root, Sylament's 18rem unless the panel names one", function (): void {
    expect($this->visit('/panel-appearance')->filter('head style')->last()->text())->toContain('--sy-sidebar-width: 20rem;')
        ->and($this->visit('/panel-compact')->filter('head style')->last()->text())->toContain('--sy-sidebar-width: 18rem;');
});
