<?php

declare(strict_types=1);

use Sylament\Tests\Fixtures\Tables\Selectors as TablesSelectors;
use Sylament\Tests\Infrastructure\Website\DocsKernel;
use Sylament\Tests\Infrastructure\WorkerDirectory;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

beforeEach(function (): void {
    DocsKernel::useSource(WorkerDirectory::path() . '/website/table-example', [
        'tables/posts.php' => "<?php\n\nuse Sylament\\Tables\\Columns\\TextColumn;\nuse Sylament\\Tables\\Table;\n\nreturn fn (Table \$table): Table => \$table\n    ->columns([\n        TextColumn::make('title')\n            ->searchable()\n            ->sortable(),\n    ]);\n",
    ]);

    $this->table = function (): mixed {
        $client = $this::getContainer()->get('test.client');
        $client->disableReboot();

        return $this->createLiveComponent('Docs:TableExample', ['example' => 'tables/posts', 'record' => 'Post'], client: $client);
    };

    // The keys of the rows the last response rendered, read from its markup: the testing API's
    // record helpers hydrate the host in the test process, whose database a request left open.
    $this->rows = static fn(mixed $tester): array => $tester->render()->crawler()->filter(TablesSelectors::ROW)->each(
        static fn(Crawler $row): int => (int) mb_substr((string) $row->attr('id'), mb_strrpos((string) $row->attr('id'), '.') + 1),
    );
});

afterEach(function (): void {
    DocsKernel::restore();
});

it("lists a record example's posts, sorted, searched and paged", function (): void {
    $paged = ($this->table)();

    expect(($this->rows)($paged))->toBe(range(1, 10))
        ->and(($this->rows)($paged->call('gotoTablePage', ['page' => 2])))->toBe([11, 12])
        ->and(($this->rows)(($this->table)()->set('tableSearch', 'twig')))->toBe([2, 6])
        ->and(($this->rows)(($this->table)()->call('sortTable', ['column' => 'title'])))->toBe([9, 7, 11, 1, 3, 5, 8, 10, 12, 4]);
});

it('refuses a record that names no fixture entity with a client error', function (): void {
    expect(fn() => $this->createLiveComponent('Docs:TableExample', ['example' => 'tables/posts', 'record' => 'Nope'])->render())
        ->toThrow(BadRequestHttpException::class);
});
