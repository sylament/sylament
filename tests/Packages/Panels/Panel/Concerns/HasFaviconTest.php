<?php

declare(strict_types=1);

it("links the panel's favicon, and none for a panel that sets none", function (): void {
    expect($this->visit('/panel-appearance')->filter('head link[rel="icon"]')->attr('href'))->toBe('/favicon-appearance.svg')
        ->and($this->visit('/panel-routing')->filter('head link[rel="icon"]'))->toHaveCount(0);
});
