<?php

declare(strict_types=1);

use Sylament\Tables\Columns\CheckboxColumn;
use Sylament\Tables\Columns\Column;
use Sylament\Tables\Columns\ImageColumn;
use Sylament\Tables\Columns\SelectColumn;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Columns\TextInputColumn;
use Sylament\Tables\Columns\ToggleColumn;
use Sylament\Tests\Fixtures\Entity\JarSeal;
use Sylament\Tests\Fixtures\Entity\Larder;
use Sylament\Tests\Fixtures\Entity\LarderBin;
use Sylament\Tests\Fixtures\Entity\LarderBinNote;
use Sylament\Tests\Fixtures\Entity\LarderJar;
use Sylament\Tests\Fixtures\Entity\Product;
use Sylament\Tests\Fixtures\Support\Selectors as SupportSelectors;
use Sylament\Tests\Fixtures\Tables\RelatedLarderTable;
use Sylament\Tests\Fixtures\Tables\Selectors;
use Symfony\Component\DomCrawler\Crawler;

beforeEach(function (): void {
    $this->larder = new Larder('Pantry');
    $this->larder->supplier = new Product('Acme');

    foreach (['plum', 'fig', 'plum'] as $position => $label) {
        $this->larder->addJar(new LarderJar($label, position: $position));
    }

    $this->items = fn(TextColumn $column): array => $this->renderViewComponent($column->record($this->larder))
        ->filter(Selectors::TEXT_ITEM)->each(static fn(Crawler $item): string => $item->text());
    $this->name = static fn(mixed $state, ?object $relatedRecord): string => sprintf('%s of %s', is_string($state) ? $state : get_debug_type($state), match (true) {
        $relatedRecord instanceof LarderJar => "jar {$relatedRecord->position}",
        $relatedRecord instanceof Product => $relatedRecord->name,
        default => get_debug_type($relatedRecord),
    });
});

it("decorates each value of every row by the record it was read off, and asks nothing about a value a row does not reach", function (): void {
    $bare = new Larder('Bare');
    $bare->addBin(new LarderBin('B1'));

    $pantry = new Larder('Pantry');
    $pantry->supplier = new Product('Acme');
    $pantry->addJar(new LarderJar('plum', seal: JarSeal::Wax));
    $pantry->addJar(new LarderJar('fig', position: 1));
    $pantry->addBin(new LarderBin('P1'));
    $pantry->addBin($bin = new LarderBin('P2'));
    $bin->addNote($note = new LarderBinNote('dry'));

    $spare = new Larder('Spare');
    $spare->supplier = new Product('Bolt');
    $spare->addJar(new LarderJar('fig', seal: JarSeal::Wax));
    $this->seed($pantry->supplier, $spare->supplier, $bare, $pantry, $spare);

    $crawler = $this->createLiveComponent(RelatedLarderTable::class)->render()->crawler();
    $badges = static fn(Larder $larder, string $color): array => $crawler
        ->filter(Selectors::cell((string) $larder->id, 'jars.label') . ' ' . SupportSelectors::BADGE . SupportSelectors::color($color))
        ->each(static fn(Crawler $badge): string => $badge->text());
    $links = static fn(Larder $larder, string $column): array => $crawler
        ->filter(Selectors::cell((string) $larder->id, $column) . ' a')
        ->each(static fn(Crawler $link): array => [$link->text(), $link->attr('href')]);

    expect([$badges($pantry, 'success'), $badges($pantry, 'danger')])->toBe([['plum'], ['fig']])
        ->and([$badges($spare, 'success'), $badges($spare, 'danger')])->toBe([['fig'], []])
        ->and($links($pantry, 'supplier.name'))->toBe([['Acme', "/suppliers/{$pantry->supplier->id}"]])
        ->and($links($spare, 'supplier.name'))->toBe([['Bolt', "/suppliers/{$spare->supplier->id}"]])
        ->and($links($pantry, 'bins.notes.text'))->toBe([['dry', "/notes/{$note->id}"]])
        ->and([$links($bare, 'supplier.name'), $links($bare, 'bins.notes.text')])->toBe([[], []]);
});

it('hands on the record several values of one read share, and none for a value read off the row, computed or defaulted', function (): void {
    $this->larder->supplier->name = 'oak,ash';
    $computed = TextColumn::make('jars.label')->state(static fn(TextColumn $column): mixed => $column->getStateFromRecord());

    expect(($this->items)(TextColumn::make('supplier.name')->separator()->badge()->formatStateUsing($this->name)))->toBe(['oak of oak,ash', 'ash of oak,ash'])
        ->and(($this->items)(TextColumn::make('name')->formatStateUsing($this->name)))->toBe(['Pantry of null'])
        ->and(($this->items)($computed->badge()->formatStateUsing($this->name)))->toBe(['plum of null', 'fig of null', 'plum of null'])
        ->and(($this->items)(TextColumn::make('bins.code')->default(['none', 'yet'])->badge()->formatStateUsing($this->name)))->toBe(['none of null', 'yet of null']);

    $this->larder->supplier->name = '';

    expect(($this->items)(TextColumn::make('supplier.name')->default('unnamed')->formatStateUsing($this->name)))->toBe(['unnamed of null']);
});

it('hands on each record of a collection the column shows whole', function (): void {
    expect(($this->items)(TextColumn::make('jars')->badge()->formatStateUsing($this->name)))
        ->toBe([LarderJar::class . ' of jar 0', LarderJar::class . ' of jar 1', LarderJar::class . ' of jar 2']);
});

it('keeps each value with its record through a distinct and a limited list', function (): void {
    expect(($this->items)(TextColumn::make('jars.label')->distinctList()->badge()->formatStateUsing($this->name)))->toBe(['plum of jar 0', 'fig of jar 1'])
        ->and(($this->items)(TextColumn::make('jars.label')->limitList(1)->formatStateUsing($this->name)))->toBe(['plum of jar 0']);
});

it('formats and links each value of a joined list with its record, and decorates the joined text once with none', function (): void {
    $seen = [];
    $linked = [];
    $spy = function (mixed $state, ?object $relatedRecord) use (&$seen): null {
        $seen[] = ($this->name)($state, $relatedRecord);

        return null;
    };
    $link = function (mixed $state, ?object $relatedRecord) use (&$linked): null {
        $linked[] = ($this->name)($state, $relatedRecord);

        return null;
    };

    expect(($this->items)(TextColumn::make('jars.label')
        ->prefix(static fn(string $state, LarderJar $relatedRecord): string => "{$relatedRecord->position} {$state}/")
        ->color($spy)->icon($spy)->iconColor($spy)->size($spy)->weight($spy)->tooltip($spy)->url($link)->copyable(static fn(): bool => false)))
        ->toBe(['0 plum/plum, 1 fig/fig, 2 plum/plum'])
        ->and(array_unique($seen))->toBe(['0 plum/plum, 1 fig/fig, 2 plum/plum of null'])
        ->and($linked)->toBe(['plum of jar 0', 'fig of jar 1', 'plum of jar 2']);
});

it('hands the default image of a blank value the record the value is missing from', function (): void {
    $this->larder->supplier = new Product('');
    $this->larder->supplier->id = 7;
    $image = ImageColumn::make('supplier.name')->record($this->larder)
        ->defaultImageUrl(static fn(Product $relatedRecord): string => "https://img.example.com/{$relatedRecord->id}.png");

    expect($this->renderViewComponent($image)->filter('img')->attr('src'))->toBe('https://img.example.com/7.png');
});

it('titles an editable cell by the record its value is read off', function (Closure $column): void {
    $cell = $column()->record($this->larder)->tooltip(static fn(mixed $state, ?Product $relatedRecord): string => "{$state} of {$relatedRecord?->name}");

    expect($this->renderViewComponent($cell)->filter(Selectors::EDITABLE_CELL)->attr('title'))->toBe('Acme of Acme');
})->with([
    'a checkbox' => [static fn(): Column => CheckboxColumn::make('supplier.name')],
    'a select' => [static fn(): Column => SelectColumn::make('supplier.name')->options(['Acme' => 'Acme'])],
    'a text input' => [static fn(): Column => TextInputColumn::make('supplier.name')],
    'a toggle' => [static fn(): Column => ToggleColumn::make('supplier.name')],
]);
