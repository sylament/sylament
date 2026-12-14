<?php

declare(strict_types=1);

use Sylament\Panels\FontProviders\BunnyFontProvider;
use Sylament\Panels\FontProviders\Contracts\FontProvider;
use Sylament\Panels\Panel;
use Symfony\Component\AssetMapper\AssetMapperInterface;
use Symfony\Component\DomCrawler\Crawler;
use Twig\Markup;

it("preloads Sylament's latin Inter file, which AssetMapper serves, only while the panel names no family of its own", function (): void {
    $preload = $this->visit('/panel-compact')->filter('head link[rel="preload"]');
    $latin = '@sylament/support/styles/fonts/inter-latin-wght-normal.woff2';

    expect($preload)->toHaveCount(1)
        ->and([$preload->attr('href'), $preload->attr('as'), $preload->attr('type'), $preload->attr('crossorigin')])
        ->toBe([$this::getContainer()->get('assets.packages')->getUrl($latin), 'font', 'font/woff2', ''])
        ->and($this::getContainer()->get(AssetMapperInterface::class)->getPublicPath($latin))->not->toBeNull()
        ->and($this->visit('/panel-appearance')->filter('head link[rel="preload"]'))->toHaveCount(0);
});

it("links each family through its provider and sets it on the panel's font tokens", function (): void {
    $head = $this->visit('/panel-appearance')->filter('head');

    expect($head->filter('link[rel="stylesheet"]:not([data-turbo-track])')->each(fn(Crawler $link): string => (string) $link->attr('href')))->toBe([
        'https://fonts.bunny.net/css?family=lexend:400,500,600,700&display=swap',
        '/fonts/fira-code.css',
        'https://fonts.googleapis.com/css2?family=Lora:wght@400;500;600;700&display=swap',
    ])
        ->and($head->filter('style')->last()->text())->toContain("--sy-font: 'Lexend', ", "--sy-font-mono: 'Fira\\20 Code', ", "--sy-font-serif: 'Lora', ");
});

it('leaves the font tokens to the stylesheet while the panel names no family', function (): void {
    expect($this->visit('/panel-compact')->filter('head style')->last()->text())->not->toContain('--sy-font');
});

it('refuses a font provider that is no FontProvider class when the head asks for its HTML', function (): void {
    $panel = Panel::make()->id('panel-font-provider')->font('Inter', provider: stdClass::class);

    expect(fn(): Markup => $panel->getFontHtml())->toThrow(
        LogicException::class,
        sprintf('The font provider "stdClass" is no class implementing %s.', FontProvider::class),
    );
});

it('keeps an explicit provider when font() is called again without one', function (): void {
    $panel = Panel::make()->id('panel-font-null')->font('Roboto', provider: BunnyFontProvider::class)->font(null);

    expect($panel->hasCustomFontFamily())->toBeFalse()
        ->and((new Crawler((string) $panel->getFontHtml()))->filter('link[rel="stylesheet"]')->attr('href'))->toStartWith('https://fonts.bunny.net/css?family=inter-variable');
});
