<?php

declare(strict_types=1);

use Sylament\Tests\Infrastructure\Website\DocsKernel;
use Sylament\Tests\Infrastructure\WorkerDirectory;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

beforeEach(function (): void {
    DocsKernel::useSource(WorkerDirectory::path() . '/website/table-example', [
        'tables/posts.php' => "<?php\n\nuse Sylament\\Tables\\Columns\\TextColumn;\nuse Sylament\\Tables\\Table;\n\nreturn fn (Table \$table): Table => \$table\n    ->columns([\n        TextColumn::make('title')\n            ->searchable()\n            ->sortable(),\n    ]);\n",
    ]);

    $this->table = fn() => $this->createLiveComponent('Docs:TableExample', ['example' => 'tables/posts', 'record' => 'Post']);
});

afterEach(function (): void {
    DocsKernel::restore();
});

it("lists a record example's posts, sorted, searched and paged", function (): void {
    ($this->table)()
        ->assertCountTableRecords(12)
        ->assertCanSeeTableRecords(range(1, 10))
        ->assertCanNotSeeTableRecords([11, 12])
        ->call('gotoTablePage', ['page' => 2])
        ->assertCanSeeTableRecords([11, 12])
        ->assertCanNotSeeTableRecords([1]);

    ($this->table)()
        ->searchTable('twig')
        ->assertCanSeeTableRecords([2, 6])
        ->assertCanNotSeeTableRecords([1, 3]);

    ($this->table)()
        ->sortTable('title')
        ->assertCanSeeTableRecords([9, 7, 11, 1, 3, 5, 8, 10, 12, 4], inOrder: true)
        ->assertCanNotSeeTableRecords([2, 6]);
});

it('refuses a record that names no fixture entity with a client error', function (): void {
    expect(fn() => $this->createLiveComponent('Docs:TableExample', ['example' => 'tables/posts', 'record' => 'Nope'])->render())
        ->toThrow(BadRequestHttpException::class);
});
