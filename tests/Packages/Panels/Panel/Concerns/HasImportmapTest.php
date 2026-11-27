<?php

declare(strict_types=1);

use Symfony\Component\DomCrawler\Crawler;

it("loads the panel's own entries through one importmap, and the application's app entry on no panel page", function (): void {
    $appearance = $this->visit('/panel-appearance')->filter('head');
    $routing = $this->visit('/panel-routing')->filter('head');

    expect($appearance->filter('script[type="importmap"]'))->toHaveCount(1)
        ->and($appearance->filter('script[type="module"]')->each(fn (Crawler $script): string => $script->text()))->toBe(["import 'sylament';import 'extra';"])
        ->and($routing->filter('script[type="module"]')->each(fn (Crawler $script): string => $script->text()))->toBe(["import 'sylament';"]);
});

it("links a runtime theme an entry imports after Sylament's sheets", function (): void {
    $packages = $this::getContainer()->get('assets.packages');

    $sheets = $this->visit('/panel-compact')->filter('head link[rel="stylesheet"]')->each(fn (Crawler $link): string => (string) $link->attr('href'));

    expect($sheets)->toBe([
        $packages->getUrl('@sylament/support/styles/index.css'),
        $packages->getUrl('@sylament/support/styles/fonts.css'),
        $packages->getUrl('styles/compact-theme.css'),
    ]);
});
