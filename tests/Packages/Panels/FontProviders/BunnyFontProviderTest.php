<?php

declare(strict_types=1);

use Sylament\Panels\FontProviders\BunnyFontProvider;
use Symfony\Component\DomCrawler\Crawler;

it("preconnects to Bunny and links its stylesheet for the family's kebab-cased name, or the URL it is handed", function (): void {
    $links = fn (?string $url): array => new Crawler('<head>' . new BunnyFontProvider()->getHtml('Inter Variable', $url) . '</head>')->filter('link')->each(
        fn (Crawler $link): array => [$link->attr('rel'), $link->attr('href')],
    );

    expect($links(null))->toBe([
        ['preconnect', 'https://fonts.bunny.net'],
        ['stylesheet', 'https://fonts.bunny.net/css?family=inter-variable:400,500,600,700&display=swap'],
    ])
        ->and($links('https://fonts.bunny.net/css?family=inter:400&a="b'))->toBe([
            ['preconnect', 'https://fonts.bunny.net'],
            ['stylesheet', 'https://fonts.bunny.net/css?family=inter:400&a="b'],
        ]);
});
