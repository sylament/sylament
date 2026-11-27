<?php

declare(strict_types=1);

use Symfony\Component\DomCrawler\Crawler;

it("links the panel's theme in place of Sylament's sheet", function (): void {
    $packages = $this::getContainer()->get('assets.packages');

    $sheets = $this->visit('/panel-appearance')->filter('head link[rel="stylesheet"][data-turbo-track]')->each(fn (Crawler $link): string => (string) $link->attr('href'));

    expect($sheets)->toBe([
        $packages->getUrl('styles/panel-theme.css'),
        $packages->getUrl('@sylament/support/styles/fonts.css'),
    ]);
});
