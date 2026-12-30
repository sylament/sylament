<?php

declare(strict_types=1);

use Sylament\Support\Icons\IconManager;
use Sylament\Tables\Columns\IconColumn;
use Sylament\Tables\Twig\TablesIconAlias;
use Sylament\Tests\Fixtures\Support\Icons\Icon;
use Sylament\Tests\Fixtures\Support\Selectors as SupportSelectors;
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

it('asks the icon and the color of each arm about the item it draws', function (): void {
    $cell = $this->renderViewComponent(IconColumn::make('counts')->record(['counts' => [2, 0, 1, '0']])
        ->trueColor(static fn(int $state): string => $state > 1 ? 'info' : 'success')
        ->trueIcon(static fn(int $state): string => $state > 1 ? 'support:star' : 'support:heart')
        ->falseColor(static fn(int|string $state): string => is_int($state) ? 'warning' : 'danger')
        ->falseIcon(static fn(int|string $state): string => is_int($state) ? 'support:heart' : 'support:star'));
    $colors = ['info', 'warning', 'success', 'danger'];

    expect($cell->filter('svg')->each(static fn(Crawler $icon): string => $icon->text()))->toBe(['Star', 'Heart', 'Heart', 'Star'])
        ->and($cell->filter('svg')->each(static fn(Crawler $icon, int $index): bool => $icon->matches(SupportSelectors::color($colors[$index]))))->toBe([true, true, true, true]);
});
