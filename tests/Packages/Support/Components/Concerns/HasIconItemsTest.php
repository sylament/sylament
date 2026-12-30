<?php

declare(strict_types=1);

use Sylament\Support\Icons\IconManager;
use Sylament\Tables\Columns\IconColumn;
use Sylament\Tables\Twig\TablesIconAlias;
use Sylament\Tests\Fixtures\Support\Icons\Icon;
use Symfony\Component\DomCrawler\Crawler;
use Twig\Markup;

it('draws the enum case or the markup an application registers for the alias of a boolean arm', function (): void {
    $this::getContainer()->get(IconManager::class)->register([
        TablesIconAlias::COLUMNS_ICON_COLUMN_TRUE => Icon::Star,
        TablesIconAlias::COLUMNS_ICON_COLUMN_FALSE => new Markup('<svg><title>Lamp</title></svg>', 'UTF-8'),
    ]);

    $cell = $this->renderViewComponent(IconColumn::make('stocked')->record(['stocked' => [true, false]])->boolean());

    expect($cell->filter('svg')->each(static fn(Crawler $icon): string => $icon->text()))->toBe(['Star', 'Lamp']);
});
