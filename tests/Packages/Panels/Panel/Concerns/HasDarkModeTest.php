<?php

declare(strict_types=1);

use Sylament\Tests\Fixtures\Support\Selectors as SupportSelectors;

it("renders the panel's dark-mode arms: forced dark on <html> beside the page's own class, the first-paint script unless dark mode is off or forced, and the switcher only behind Filament's whole gate", function (string $uri, ?string $htmlClass, int $scripts, int $switchers): void {
    $page = $this->visit($uri);

    expect([$page->filter('html')->attr('class'), $page->filter(SupportSelectors::THEME_SCRIPT)->count(), $page->filter(SupportSelectors::THEME_SWITCHER)->count()])
        ->toBe([$htmlClass, $scripts, $switchers]);
})->with([
    'the defaults' => ['/panel-routing', null, 1, 1],
    'the defaults, on a simple page' => ['/panel-routing/sign-in', null, 1, 1],
    'forced dark' => ['/dark-forced/html-class-page', 'dark fixture-root', 0, 0],
    'forced dark, on a simple page' => ['/dark-forced/sign-in', 'dark', 0, 0],
    'dark mode off' => ['/dark-disabled', null, 0, 0],
    'dark mode off, on a simple page' => ['/dark-disabled/sign-in', null, 0, 0],
    'dark mode off and forced, which stays off' => ['/dark-disabled-forced', null, 0, 0],
    'the switcher off' => ['/dark-switcherless', null, 1, 0],
    'the switcher off, on a simple page' => ['/dark-switcherless/sign-in', null, 1, 0],
]);
