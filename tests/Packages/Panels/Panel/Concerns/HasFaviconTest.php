<?php

declare(strict_types=1);

it("links the panel's favicon, a data: URI as it is, and none for a panel that sets none", function (): void {
    expect($this->visit('/panel-appearance')->filter('head link[rel="icon"]')->attr('href'))->toBe('/favicon-appearance.svg')
        ->and($this->visit('/panel-branded')->filter('head link[rel="icon"]')->attr('href'))->toBe('data:image/png;base64,iVBORw0KGgo=')
        ->and($this->visit('/panel-routing')->filter('head link[rel="icon"]'))->toHaveCount(0);
});
