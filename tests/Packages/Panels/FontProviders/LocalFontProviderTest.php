<?php

declare(strict_types=1);

use Sylament\Panels\FontProviders\LocalFontProvider;
use Symfony\Component\DomCrawler\Crawler;

it('links the stylesheet it is handed, and prints nothing without one', function (): void {
    expect(new Crawler('<head>' . new LocalFontProvider()->getHtml('Lexend', '/fonts/lexend.css') . '</head>')->filter('link[rel="stylesheet"]')->attr('href'))->toBe('/fonts/lexend.css')
        ->and((string) new LocalFontProvider()->getHtml('Lexend'))->toBe('');
});
