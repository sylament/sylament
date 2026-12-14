<?php

declare(strict_types=1);

use Sylament\Tables\Columns\TextColumn;
use Sylament\Tests\Fixtures\Tables\ColumnChromeTable;
use Sylament\Tests\Fixtures\Tables\Selectors;

it('hides a column from a breakpoint up, or shows it only from one, on its header, search and body cells', function (): void {
    $crawler = $this->createLiveComponent(ColumnChromeTable::class)->render()->crawler();

    expect($crawler->filter(Selectors::headerCell('note'))->matches(Selectors::hiddenFrom('md')))->toBeTrue()
        ->and($crawler->filter(Selectors::columnSearch('note'))->closest('td')?->matches(Selectors::hiddenFrom('md')))->toBeTrue()
        ->and($crawler->filter(Selectors::cell('lamp', 'note'))->matches(Selectors::hiddenFrom('md')))->toBeTrue()
        ->and($crawler->filter(Selectors::headerCell('summary'))->matches(Selectors::visibleFrom('lg')))->toBeTrue()
        ->and($crawler->filter(Selectors::cell('lamp', 'summary'))->matches(Selectors::visibleFrom('lg')))->toBeTrue()
        ->and($crawler->filter(Selectors::headerCell('name')))->toHaveCount(1)
        ->and($crawler->filter(Selectors::headerCell('name'))->matches(Selectors::RESPONSIVE))->toBeFalse()
        ->and($crawler->filter(Selectors::cell('lamp', 'name')))->toHaveCount(1)
        ->and($crawler->filter(Selectors::cell('lamp', 'name'))->matches(Selectors::RESPONSIVE))->toBeFalse();
});

it('refuses a breakpoint outside sm, md, lg, xl and 2xl, naming the column and the breakpoint, also from a closure', function (TextColumn $column, string $reader, string $breakpoint): void {
    expect(fn(): mixed => $column->{$reader}())
        ->toThrow(InvalidArgumentException::class, "The [note] column cannot be hidden or shown from [{$breakpoint}]: use sm, md, lg, xl or 2xl.");
})->with([
    'visibleFrom with 3xl' => [fn(): TextColumn => TextColumn::make('note')->visibleFrom('3xl'), 'getVisibleFrom', '3xl'],
    'hiddenFrom with MD' => [fn(): TextColumn => TextColumn::make('note')->hiddenFrom('MD'), 'getHiddenFrom', 'MD'],
    'hiddenFrom with a closure answering 3xl' => [fn(): TextColumn => TextColumn::make('note')->hiddenFrom(static fn(): string => '3xl'), 'getHiddenFrom', '3xl'],
]);
