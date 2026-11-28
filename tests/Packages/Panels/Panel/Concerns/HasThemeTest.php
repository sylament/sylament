<?php

declare(strict_types=1);

use Sylament\Tests\Fixtures\Support\Selectors as SupportSelectors;
use Symfony\Component\DomCrawler\Crawler;

it("links the panel's theme in place of Sylament's sheet", function (): void {
    $packages = $this::getContainer()->get('assets.packages');

    $sheets = $this->visit('/panel-appearance')->filter('head link[rel="stylesheet"][data-turbo-track]')->each(fn (Crawler $link): string => (string) $link->attr('href'));

    expect($sheets)->toBe([
        $packages->getUrl('styles/panel-theme.css'),
        $packages->getUrl('@sylament/support/styles/fonts.css'),
    ]);
});

it("links a theme the panel names as a Theme in place of Sylament's sheet, and Sylament's sheet when it names none", function (): void {
    $packages = $this::getContainer()->get('assets.packages');
    $firstSheet = fn (string $uri): ?string => $this->visit($uri)->filter('head link[rel="stylesheet"]')->first()->attr('href');

    expect($firstSheet('/panel-themed'))->toBe($packages->getUrl('styles/panel-theme.css'))
        ->and($firstSheet('/panel-stylesheets'))->toBe($packages->getUrl('@sylament/support/styles/index.css'));
});

it("seeds the first-paint script and the theme switcher with the panel's default theme mode, system unless it sets one", function (): void {
    $modes = function (string $uri): array {
        $page = $this->visit($uri);

        return [$page->filter(SupportSelectors::THEME_SCRIPT)->attr('data-default-mode'), $page->filter(SupportSelectors::THEME_SWITCHER)->attr(SupportSelectors::THEME_SWITCHER_DEFAULT_MODE)];
    };

    expect($modes('/dark-default'))->toBe(['dark', 'dark'])
        ->and($modes('/dark-default/sign-in'))->toBe(['dark', 'dark'])
        ->and($modes('/panel-routing'))->toBe(['system', 'system']);
});
