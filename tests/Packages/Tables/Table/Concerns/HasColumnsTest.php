<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Actions\Testing\TestAction;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;
use Sylament\Tests\Fixtures\Entity\LarderJar;
use Sylament\Tests\Fixtures\Schemas\HookLog;
use Sylament\Tests\Fixtures\Tables\AlignedColumnsTable;
use Sylament\Tests\Fixtures\Tables\ClickableCellsLarderJarTable;
use Sylament\Tests\Fixtures\Tables\RecordHiddenColumnLarderJarTable;
use Sylament\Tests\Fixtures\Tables\Selectors;
use Symfony\Component\DomCrawler\Crawler;

it('heads only the columns of the last set it is given', function (array $props, string $present, string $absent): void {
    $this->seed(new LarderJar('Apricot'));

    $crawler = $this->createLiveComponent(ClickableCellsLarderJarTable::class, $props)->render()->crawler();

    expect($crawler->filter(Selectors::headerCell($present)))->toHaveCount(1)
        ->and($crawler->filter(Selectors::headerCell($absent)))->toHaveCount(0);
})->with([
    'one set' => [[], 'label', 'note'],
    'a second set' => [['replacesColumns' => true], 'note', 'label'],
]);

it('forgets which columns of a set it replaces were visible', function (): void {
    $table = new AlignedColumnsTable()->getTable()->columns([TextColumn::make('name'), TextColumn::make('sku')]);
    $visibleBefore = array_keys($table->getVisibleColumns());

    $table->columns([TextColumn::make('note')]);

    expect($visibleBefore)->toBe(['name', 'sku'])
        ->and(array_keys($table->getVisibleColumns()))->toBe(['note']);
});

it('asks its columns whether they are visible on the first read only, until the answer is flushed', function (): void {
    $asked = 0;
    $table = new AlignedColumnsTable()->getTable()->columns([
        TextColumn::make('name')->visible(static function () use (&$asked): bool {
            $asked++;

            return true;
        }),
    ]);

    $table->getVisibleColumns();

    $askedByOneRead = $asked;
    $table->getVisibleColumns();
    $askedByTwoReads = $asked;
    $table->flushCachedVisibleColumns();
    $table->getVisibleColumns();

    expect($askedByOneRead)->toBeGreaterThan(0)
        ->and($askedByTwoReads)->toBe($askedByOneRead)
        ->and($asked)->toBe(2 * $askedByOneRead);
});

it('draws the columns it drew before a live call on a row whose columns are hidden for that row, on every lane', function (string $action, Closure $arguments): void {
    $this->seed($plum = new LarderJar('Plum'), $pear = new LarderJar('Pear'));

    $drawn = static fn(Crawler $crawler): array => array_map(static fn(string $column): array => [
        $crawler->filter(Selectors::headerCell($column))->count(),
        $crawler->filter(Selectors::cell((string) $plum->id, $column))->count(),
        $crawler->filter(Selectors::cell((string) $pear->id, $column))->count(),
    ], ['label' => 'label', 'opener' => 'opener', 'position' => 'position']);
    $tester = $this->createLiveComponent(RecordHiddenColumnLarderJarTable::class);
    $firstRender = $drawn($tester->render()->crawler());

    $tester->call($action, $arguments($plum));

    expect($firstRender)->toBe(['label' => [1, 1, 1], 'opener' => [1, 1, 1], 'position' => [1, 1, 1]])
        ->and($drawn($tester->render()->crawler()))->toBe($firstRender);
})->with([
    'the write' => ['updateTableColumnState', static fn(LarderJar $jar): array => ['column' => 'label', 'record' => (string) $jar->id, 'input' => 'Forged']],
    'the closure click' => ['callTableColumnAction', static fn(LarderJar $jar): array => ['name' => 'opener', 'recordKey' => (string) $jar->id]],
    'the column action' => ['mountAction', static fn(LarderJar $jar): array => ['name' => 'restack', 'context' => ['table' => true, 'recordKey' => (string) $jar->id]]],
]);

it("mounts a column's action by its name, on the record of the row", function (): void {
    $this->seed(new LarderJar('Apricot'), $bramble = new LarderJar('Bramble'));

    $this->createLiveComponent(ClickableCellsLarderJarTable::class)->callAction(TestAction::make('restack')->table($bramble));

    expect($this::getContainer()->get(HookLog::class)->hooks)->toBe(['restack Bramble']);
});

it("forgets the action of a column a second set replaces, so a client's mount of its name runs nothing", function (): void {
    $this->seed(new LarderJar('Apricot'), $bramble = new LarderJar('Bramble'));

    $tester = $this->createLiveComponent(ClickableCellsLarderJarTable::class, ['replacesColumns' => true]);
    $tester->render();
    $tester->call('mountAction', ['name' => 'restack', 'context' => ['table' => true, 'recordKey' => (string) $bramble->id]]);

    expect($this::getContainer()->get(HookLog::class)->hooks)->toBe([]);
});

it('keeps the action a column of the second set still holds when it replaces the first', function (): void {
    $kept = Action::make('peek');
    $table = new AlignedColumnsTable()->getTable()->columns([TextColumn::make('name')->action($kept), TextColumn::make('sku')->action(Action::make('drop'))]);

    $table->columns([TextColumn::make('name')->action($kept)]);

    expect($table->getAction('peek'))->toBe($kept)
        ->and($table->getAction('drop'))->toBeNull();
});

it('refuses two columns of one name in a set, before it touches the set it holds', function (): void {
    $table = new AlignedColumnsTable()->getTable()->columns([TextColumn::make('name')->action(Action::make('peek'))]);

    expect(fn(): Table => $table->columns([TextColumn::make('sku'), TextColumn::make('sku')]))
        ->toThrow(LogicException::class, 'The table lists more than one column named [sku]: give the second its own name and a state().')
        ->and(array_keys($table->getColumns()))->toBe(['name'])
        ->and($table->getAction('peek'))->toBeInstanceOf(Action::class);
});
