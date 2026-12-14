<?php

declare(strict_types=1);

use Sylament\Tests\Fixtures\Entity\JarSeal;
use Sylament\Tests\Fixtures\Entity\LarderJar;
use Sylament\Tests\Fixtures\Entity\ShelvedPreserve;
use Sylament\Tests\Fixtures\Schemas\HookLog;
use Sylament\Tests\Fixtures\Support\Selectors as SupportSelectors;
use Sylament\Tests\Fixtures\Tables\LockableReorderLarderJarTable;
use Sylament\Tests\Fixtures\Tables\Selectors;
use Sylament\Tests\Fixtures\Tables\SpotReorderablePreserveTable;
use Sylament\Tests\Fixtures\Tables\SummarizedJarTable;
use Symfony\Component\DomCrawler\Crawler;

describe('the reorder mode', function (): void {
    it('lists every row on one page while reordering, and pages again once done', function (): void {
        $this->seed(new LarderJar('Apple', position: 1), new LarderJar('Banana', position: 2), new LarderJar('Cherry', position: 3));

        $tester = $this->createLiveComponent(LockableReorderLarderJarTable::class)->call('toggleTableReordering');

        expect($tester->render()->crawler()->filter(Selectors::ROW))->toHaveCount(3)
            ->and($tester->call('toggleTableReordering')->render()->crawler()->filter(Selectors::ROW))->toHaveCount(2);
    });

    it('keeps its pages while reordering when the table pages while reordering', function (): void {
        $this->seed(new LarderJar('Apple', position: 1), new LarderJar('Banana', position: 2), new LarderJar('Cherry', position: 3));

        $reordering = $this->createLiveComponent(LockableReorderLarderJarTable::class, ['variants' => ['paginatedWhileReordering']])
            ->call('toggleTableReordering')
            ->render()
            ->crawler();

        expect($reordering->filter(Selectors::ROW))->toHaveCount(2)
            ->and($reordering)->toContainElement('tbody' . SupportSelectors::SORTABLE_CONTROLLER);
    });

    it('ignores an order and drops a standing mode once the table stops being reorderable', function (): void {
        $this->seed($first = new LarderJar('Apple', position: 1), $second = new LarderJar('Banana', position: 2));

        $page = $this->createLiveComponent(LockableReorderLarderJarTable::class)
            ->call('toggleTableReordering')
            ->set('locked', true)
            ->call('reorderTable', ['order' => [(string) $second->id, (string) $first->id]])
            ->render()
            ->crawler();

        expect($page)->toContainElement(Selectors::sortTrigger('label'))
            ->and($page->filter('tbody' . SupportSelectors::SORTABLE_CONTROLLER))->toHaveCount(0)
            ->and($this::getContainer()->get(HookLog::class)->hooks)->toBe([])
            ->and($this->reload($first)->position)->toBe(1)
            ->and($this->reload($second)->position)->toBe(2);
    });
});

describe('reorderTable()', function (): void {
    it('gives the posted records their positions by their place in the order, handing the order to its before and after hooks, the reorder mode off, and lists them in it', function (): void {
        $this->seed($apple = new LarderJar('Apple', position: 1), $banana = new LarderJar('Banana', position: 2), $cherry = new LarderJar('Cherry', position: 3));
        $order = [(string) $cherry->id, (string) $apple->id, (string) $banana->id];

        $this->createLiveComponent(LockableReorderLarderJarTable::class)
            ->call('reorderTable', ['order' => $order])
            ->assertCanSeeTableRecords([$cherry, $apple], inOrder: true);

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe(['before ' . implode(',', $order), 'after ' . implode(',', $order)])
            ->and($this->reload($cherry)->position)->toBe(1)
            ->and($this->reload($apple)->position)->toBe(2)
            ->and($this->reload($banana)->position)->toBe(3);
    });

    it("reads a descending table's order from the end", function (): void {
        $this->seed($apple = new LarderJar('Apple', position: 1), $banana = new LarderJar('Banana', position: 2), $cherry = new LarderJar('Cherry', position: 3), $date = new LarderJar('Date', position: 4));

        $this->createLiveComponent(LockableReorderLarderJarTable::class, ['variants' => ['desc']])
            ->call('reorderTable', ['order' => [(string) $apple->id, (string) $cherry->id]]);

        expect($this->reload($cherry)->position)->toBe(1)
            ->and($this->reload($banana)->position)->toBe(2)
            ->and($this->reload($apple)->position)->toBe(3)
            ->and($this->reload($date)->position)->toBe(4);
    });

    it('reorders the positions the posted records hold among them, so the records it does not list keep their place', function (array $variants, ?string $search, array $labels): void {
        $this->seed(
            $apple = new LarderJar('Apple', seal: JarSeal::Wax, position: 1),
            $bramble = new LarderJar('Bramble', position: 2),
            $cherry = new LarderJar('Cherry', seal: JarSeal::Wax, position: 3),
            $date = new LarderJar('Date', position: 4),
        );
        $jars = ['Apple' => $apple, 'Bramble' => $bramble, 'Cherry' => $cherry, 'Date' => $date];

        $tester = $this->createLiveComponent(LockableReorderLarderJarTable::class, ['variants' => $variants])->call('toggleTableReordering');
        $tester = $search === 'sealed' ? $tester->filterTable('sealed') : $tester->call('gotoTablePage', ['page' => 2]);
        $listed = $tester->render()->crawler()->filter(Selectors::ROW . SupportSelectors::SORTABLE_ITEM)->each(static fn(Crawler $row): ?string => $row->attr('data-sortable-item'));

        $tester->call('reorderTable', ['order' => array_reverse($listed)]);

        expect(array_map(fn(string $label): int => $this->reload($jars[$label])->position, array_keys($jars)))->toBe($labels);
    })->with([
        'the second page' => [['paginatedWhileReordering'], null, [1, 2, 4, 3]],
        'a filter' => [['filtered'], 'sealed', [3, 2, 1, 4]],
    ]);

    it('reads a key the order repeats once, so the records it does not list keep their place', function (): void {
        $this->seed(
            $apple = new LarderJar('Apple', position: 1),
            $bramble = new LarderJar('Bramble', position: 2),
            $cherry = new LarderJar('Cherry', position: 3),
            $date = new LarderJar('Date', position: 4),
        );

        $tester = $this->createLiveComponent(LockableReorderLarderJarTable::class, ['variants' => []])->call('toggleTableReordering');
        $listed = $tester->render()->crawler()->filter(Selectors::ROW . SupportSelectors::SORTABLE_ITEM)->each(static fn(Crawler $row): ?string => $row->attr('data-sortable-item'));

        $tester->call('reorderTable', ['order' => [$listed[2], $listed[2], $listed[0]]]);

        expect(array_map(fn(LarderJar $jar): int => $this->reload($jar)->position, [$apple, $bramble, $cherry, $date]))->toBe([3, 2, 1, 4]);
    });

    it('reorders the positions of the records a search lists among them', function (): void {
        $this->seed($apple = new LarderJar('Apple', position: 1), $bramble = new LarderJar('Bramble', position: 2), $apricot = new LarderJar('Apricot', position: 3));

        $tester = $this->createLiveComponent(SummarizedJarTable::class, ['variants' => ['reorderable', 'unsummarized']])
            ->searchTable('Ap')
            ->call('toggleTableReordering');
        $listed = $tester->render()->crawler()->filter(Selectors::ROW . SupportSelectors::SORTABLE_ITEM)->each(static fn(Crawler $row): ?string => $row->attr('data-sortable-item'));

        $tester->call('reorderTable', ['order' => array_reverse($listed)]);

        expect($this->reload($apricot)->position)->toBe(1)
            ->and($this->reload($bramble)->position)->toBe(2)
            ->and($this->reload($apple)->position)->toBe(3);
    });

    it('numbers the posted records from 1 when their positions are null or tie', function (array $positions): void {
        $this->seed($apricot = new ShelvedPreserve('Apricot', position: $positions[0]), $blackcurrant = new ShelvedPreserve('Blackcurrant', position: $positions[1]));

        $this->createLiveComponent(SpotReorderablePreserveTable::class)
            ->call('reorderTable', ['order' => [(string) $blackcurrant->id, (string) $apricot->id]]);

        expect($this->reload($blackcurrant)->spot->position)->toBe(1)
            ->and($this->reload($apricot)->spot->position)->toBe(2);
    })->with([
        'null' => [[null, null]],
        'one null' => [[null, 5]],
        'tied' => [[3, 3]],
    ]);

    it('writes the order as one transaction of an update per record', function (): void {
        $this->seed($apple = new LarderJar('Apple', position: 1), $banana = new LarderJar('Banana', position: 2), $cherry = new LarderJar('Cherry', position: 3));

        $this->createLiveComponent(LockableReorderLarderJarTable::class)
            ->call('reorderTable', ['order' => [(string) $cherry->id, (string) $apple->id, (string) $banana->id]]);

        $statements = $this->statementsRun();
        $start = array_search('"START TRANSACTION"', $statements, true);
        $commit = array_search('"COMMIT"', $statements, true);

        expect($start)->toBeInt()
            ->and($commit)->toBeInt()
            ->and(array_map(static fn(string $sql): string => mb_substr($sql, 0, 17), array_slice($statements, (int) $start + 1, (int) $commit - (int) $start - 1)))
            ->toBe(array_fill(0, 3, 'UPDATE LarderJar '));
    });

    it('gives no position to a key the query does not answer for, nor to a value that is no key', function (): void {
        $this->seed($apple = new LarderJar('Apple', position: 5), $banana = new LarderJar('Banana', position: 7), $spare = new LarderJar('Spare', position: 9));

        $this->createLiveComponent(LockableReorderLarderJarTable::class, ['variants' => ['scoped']])
            ->call('reorderTable', ['order' => [(string) $banana->id, '99999', (string) $spare->id, (string) $apple->id]]);

        expect($this->reload($banana)->position)->toBe(5)
            ->and($this->reload($spare)->position)->toBe(9)
            ->and($this->reload($apple)->position)->toBe(7);

        $this->createLiveComponent(LockableReorderLarderJarTable::class)
            ->call('reorderTable', ['order' => [(string) $apple->id, ['smuggled'], (string) $banana->id]]);

        expect($this->reload($apple)->position)->toBe(5)
            ->and($this->reload($banana)->position)->toBe(7);
    });

    it('resolves an order too wide for one statement one chunk at a time', function (): void {
        $this->seed($apple = new LarderJar('Apple'), $banana = new LarderJar('Banana'));

        $this->createLiveComponent(LockableReorderLarderJarTable::class)
            ->call('reorderTable', ['order' => [(string) $apple->id, ...array_map(strval(...), range(100_001, 101_999)), (string) $banana->id]]);

        expect(array_filter($this->statementsRun(), static fn(string $sql): bool => str_contains($sql, ' IN (')))->toHaveCount(2)
            ->and($this->reload($apple)->position)->toBe(1)
            ->and($this->reload($banana)->position)->toBe(2);
    });

    it('writes a position its embeddable holds', function (): void {
        $this->seed($apricot = new ShelvedPreserve('Apricot', position: 1), $blackcurrant = new ShelvedPreserve('Blackcurrant', position: 2));

        $this->createLiveComponent(SpotReorderablePreserveTable::class)
            ->call('reorderTable', ['order' => [(string) $blackcurrant->id, (string) $apricot->id]]);

        expect($this->reload($blackcurrant)->spot->position)->toBe(1)
            ->and($this->reload($apricot)->spot->position)->toBe(2);
    });

    it('refuses to reorder records the table does not query', function (): void {
        expect(fn() => $this->createLiveComponent(LockableReorderLarderJarTable::class, ['variants' => ['arrayRecords']])->call('reorderTable', ['order' => ['plum']]))
            ->toThrow(LogicException::class, 'Table [' . LockableReorderLarderJarTable::class . '] reorders records it does not query; a position column is written through the [query()] and [relationship()] lanes only.');
    });
});

describe('moveTableRecord()', function (): void {
    it('swaps a record with its neighbour in the direction it moves, writing the whole order through reorderTable()', function (string $direction, array $labels): void {
        $this->seed($apple = new LarderJar('Apple', position: 1), $banana = new LarderJar('Banana', position: 2), $cherry = new LarderJar('Cherry', position: 3));
        $jars = ['Apple' => $apple, 'Banana' => $banana, 'Cherry' => $cherry];
        $order = implode(',', array_map(static fn(string $label): string => (string) $jars[$label]->id, $labels));

        $this->createLiveComponent(LockableReorderLarderJarTable::class)
            ->call('toggleTableReordering')
            ->call('moveTableRecord', ['recordKey' => (string) $banana->id, 'direction' => $direction]);

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe(["before {$order}", "after {$order}"])
            ->and(array_map(fn(string $label): int => $this->reload($jars[$label])->position, $labels))->toBe([1, 2, 3]);
    })->with([
        'up' => ['up', ['Banana', 'Apple', 'Cherry']],
        'down' => ['down', ['Apple', 'Cherry', 'Banana']],
    ]);

    it('moves a record among the positions of the records a search lists', function (): void {
        $this->seed($apple = new LarderJar('Apple', position: 1), $bramble = new LarderJar('Bramble', position: 2), $apricot = new LarderJar('Apricot', position: 3));

        $this->createLiveComponent(SummarizedJarTable::class, ['variants' => ['reorderable', 'unsummarized']])
            ->searchTable('Ap')
            ->call('toggleTableReordering')
            ->call('moveTableRecord', ['recordKey' => (string) $apricot->id, 'direction' => 'up']);

        expect($this->reload($apricot)->position)->toBe(1)
            ->and($this->reload($bramble)->position)->toBe(2)
            ->and($this->reload($apple)->position)->toBe(3);
    });

    it('writes nothing for a move past either end, outside the reorder mode, for a key the table does not list, or in a direction other than up or down', function (array $variants, bool $reordering, string $label, string $direction): void {
        $this->seed($apple = new LarderJar('Apple', position: 1), $banana = new LarderJar('Banana', position: 2), $spare = new LarderJar('Spare', position: 3));
        $jars = ['Apple' => $apple, 'Banana' => $banana, 'Spare' => $spare];

        $tester = $this->createLiveComponent(LockableReorderLarderJarTable::class, ['variants' => $variants]);

        if ($reordering) {
            $tester->call('toggleTableReordering');
        }

        $tester->call('moveTableRecord', ['recordKey' => (string) $jars[$label]->id, 'direction' => $direction]);

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe([])
            ->and([$this->reload($apple)->position, $this->reload($banana)->position, $this->reload($spare)->position])->toBe([1, 2, 3]);
    })->with([
        'the first record up' => [[], true, 'Apple', 'up'],
        'the last record down' => [[], true, 'Spare', 'down'],
        'outside the reorder mode' => [[], false, 'Banana', 'up'],
        'a record the query leaves out' => [['scoped'], true, 'Spare', 'up'],
        'sideways' => [[], true, 'Banana', 'left'],
    ]);
});
