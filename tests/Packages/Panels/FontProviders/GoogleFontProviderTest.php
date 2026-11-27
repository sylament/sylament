<?php

declare(strict_types=1);

use Sylament\Panels\FontProviders\GoogleFontProvider;
use Symfony\Component\DomCrawler\Crawler;

it("preconnects to Google's two origins and links its stylesheet for the family", function (): void {
    $links = new Crawler('<head>' . new GoogleFontProvider()->getHtml('Open Sans') . '</head>')->filter('link')->each(
        fn (Crawler $link): array => [$link->attr('rel'), $link->attr('href'), $link->attr('crossorigin')],
    );

    expect($links)->toBe([
        ['preconnect', 'https://fonts.googleapis.com', null],
        ['preconnect', 'https://fonts.gstatic.com', ''],
        ['stylesheet', 'https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;500;600;700&display=swap', null],
    ]);
});
