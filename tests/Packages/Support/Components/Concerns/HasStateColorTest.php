<?php

declare(strict_types=1);

use Sylament\Tables\Columns\TextColumn;
use Sylament\Tests\Fixtures\Forms\ColoredLevel;
use Sylament\Tests\Fixtures\Support\Selectors as SupportSelectors;
use Sylament\Tests\Fixtures\Tables\Selectors;
use Symfony\Component\DomCrawler\Crawler;

it("colors each item by its color, a colors map or the state's own color, and leaves it uncolored otherwise", function (): void {
    $item = fn(mixed $state, TextColumn $column): Crawler => $this->renderViewComponent($column->record(['level' => $state]))->filter(Selectors::TEXT_ITEM);

    expect($item('oak', TextColumn::make('level')->color('success'))->matches(SupportSelectors::color('success')))->toBeTrue()
        ->and($item('oak', TextColumn::make('level')->colors(['danger' => 'ash', 'success' => 'oak']))->matches(SupportSelectors::color('success')))->toBeTrue()
        ->and($item(ColoredLevel::Low, TextColumn::make('level'))->matches(SupportSelectors::color('success')))->toBeTrue()
        ->and($item(ColoredLevel::Unrated, TextColumn::make('level'))->matches(SupportSelectors::GRAY))->toBeTrue()
        ->and($item('oak', TextColumn::make('level'))->matches(SupportSelectors::GRAY))->toBeTrue();
});

it('resolves a colors map to its last matching entry, and false to no color without asking the state', function (): void {
    $item = fn(mixed $state, TextColumn $column): Crawler => $this->renderViewComponent($column->record(['level' => $state]))->filter(Selectors::TEXT_ITEM);

    expect($item('oak', TextColumn::make('level')->colors(['gray', 'success' => 'oak']))->matches(SupportSelectors::color('success')))->toBeTrue()
        ->and($item('oak', TextColumn::make('level')->colors(['success' => 'oak', 'gray']))->matches(SupportSelectors::color('gray')))->toBeTrue()
        ->and($item(ColoredLevel::Low, TextColumn::make('level')->color(false))->matches(SupportSelectors::GRAY))->toBeTrue();
});

it("hands a colors closure each badge's own value", function (): void {
    $cell = $this->renderViewComponent(TextColumn::make('status')->record(['status' => ['live', 'draft']])->badge()
        ->colors(['success' => fn(string $state): bool => $state === 'live']));

    expect($cell)->toContainElement(SupportSelectors::BADGE . SupportSelectors::color('success'), 'live')
        ->and($cell)->toContainElement(SupportSelectors::BADGE . SupportSelectors::color('primary'), 'draft');
});

it('refuses a true color, naming the column', function (): void {
    expect(fn(): mixed => TextColumn::make('status')->color(true)->getColor('live'))
        ->toThrow(LogicException::class, 'Color of column [status] must be a palette name, a shade map, or false; true given.');
});

it("judges the colors of a cloned column on the clone's record", function (): void {
    $column = TextColumn::make('status')->colors(['success' => fn(array $record): bool => $record['status'] === 'ok'])->record(['status' => 'bad']);

    expect($column->getCloneForRecord(['status' => 'ok'])->getColor('ok'))->toBe('success');
});
