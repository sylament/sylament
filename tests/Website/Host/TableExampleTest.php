<?php

declare(strict_types=1);

use Sylament\Tests\Fixtures\Actions\Selectors as ActionsSelectors;
use Sylament\Tests\Fixtures\Support\Selectors as SupportSelectors;
use Sylament\Tests\Fixtures\Tables\Selectors as TablesSelectors;
use Sylament\Tests\Infrastructure\Website\DocsKernel;
use Sylament\Tests\Infrastructure\WorkerDirectory;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

beforeEach(function (): void {
    DocsKernel::useSource(WorkerDirectory::path() . '/website/table-example', [
        'tables/posts.php' => "<?php\n\nuse Sylament\\Tables\\Columns\\TextColumn;\nuse Sylament\\Tables\\Table;\n\nreturn fn (Table \$table): Table => \$table\n    ->columns([\n        TextColumn::make('title')\n            ->searchable()\n            ->sortable(),\n    ]);\n",
        'tables/post-tags.php' => "<?php\n\nuse Sylament\\Actions\\AttachAction;\nuse Sylament\\Actions\\DetachAction;\nuse Sylament\\Tables\\Columns\\TextColumn;\nuse Sylament\\Tables\\Table;\n\nreturn fn (Table \$table): Table => \$table\n    ->recordTitleAttribute('name')\n    ->columns([\n        TextColumn::make('name'),\n    ])\n    ->headerActions([\n        AttachAction::make()\n            ->preloadRecordSelect(),\n    ])\n    ->recordActions([\n        DetachAction::make(),\n    ]);\n",
        'tables/author-posts.php' => "<?php\n\nuse Sylament\\Actions\\AssociateAction;\nuse Sylament\\Actions\\DissociateAction;\nuse Sylament\\Tables\\Columns\\TextColumn;\nuse Sylament\\Tables\\Table;\n\nreturn fn (Table \$table): Table => \$table\n    ->recordTitleAttribute('title')\n    ->columns([\n        TextColumn::make('title'),\n    ])\n    ->headerActions([\n        AssociateAction::make()\n            ->preloadRecordSelect(),\n    ])\n    ->recordActions([\n        DissociateAction::make(),\n    ]);\n",
    ]);

    $this->table = function (): mixed {
        $client = $this::getContainer()->get('test.client');
        $client->disableReboot();

        return $this->createLiveComponent('Docs:TableExample', ['example' => 'tables/posts', 'record' => 'Post'], client: $client);
    };

    // One kernel for every request, as KeepsWritesTest explains; each host renders once before
    // any write, so its props are the ones the compile signs.
    $this->related = function (string $example, string $relationship): mixed {
        $client = $this::getContainer()->get('test.client');
        $client->disableReboot();

        $tester = $this->createLiveComponent('Docs:TableExample', ['example' => $example, 'relationship' => $relationship], client: $client);
        $tester->render();

        return $tester;
    };

    // The keys of the rows the last response rendered, read from its markup: the testing API's
    // record helpers hydrate the host in the test process, whose database a request left open.
    $this->rows = static fn(mixed $tester): array => $tester->render()->crawler()->filter(TablesSelectors::ROW)->each(
        static fn(Crawler $row): int => (int) mb_substr((string) $row->attr('id'), mb_strrpos((string) $row->attr('id'), '.') + 1),
    );

    // Raw calls, for the same reason: the testing API resolves the mounted action on the host
    // hydrated in the test process.
    $this->mount = static fn(mixed $tester, string $name, ?string $recordKey = null): mixed => $tester
        ->call('mountAction', ['name' => $name, 'context' => ['table' => true, ...($recordKey === null ? [] : ['recordKey' => $recordKey])]]);

    // Each trigger's label, its first one for a record action, which every row repeats.
    $this->triggers = static fn(mixed $tester, string ...$names): array => array_map(
        static fn(string $name): string => $tester->render()->crawler()->filter(ActionsSelectors::trigger($name))->first()->text(),
        $names,
    );

    $this->modal = static fn(mixed $tester): array => [
        'heading' => $tester->render()->crawler()->filter(SupportSelectors::MODAL_HEADING)->text(),
        'options' => $tester->render()->crawler()->filter(ActionsSelectors::RECORD_SELECT . ' option[value]:not([value=""])')->each(
            static fn(Crawler $option): string => $option->attr('value') . ' ' . $option->text(),
        ),
        'submit' => $tester->render()->crawler()->filter(SupportSelectors::MODAL_SUBMIT)->text(),
    ];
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

it("lists the first post's tags, attaching and detaching one in requests that replay the write", function (): void {
    $reloaded = ($this->related)('tables/post-tags', 'Post.tags');
    $preview = ($this->related)('tables/post-tags', 'Post.tags');
    $listed = ($this->rows)($reloaded);
    $triggers = ($this->triggers)($reloaded, 'attach', 'detach');

    $attachModal = ($this->modal)(($this->mount)($preview, 'attach'));
    $attached = ($this->rows)($preview->set('mountedActionsData.0', ['recordId' => '3'])->call('callMountedAction')->refresh());

    $detachModal = ($this->modal)(($this->mount)($preview, 'detach', '1'));
    $detached = ($this->rows)($preview->call('callMountedAction')->refresh());

    expect($listed)->toBe([1, 2])
        ->and($triggers)->toBe(['Attach', 'Detach'])
        ->and($attachModal)->toBe(['heading' => 'Attach Tag', 'options' => ['4 doctrine', '5 testing', '3 twig'], 'submit' => 'Attach'])
        ->and($attached)->toBe([1, 2, 3])
        ->and($detachModal)->toBe(['heading' => 'Detach php', 'options' => [], 'submit' => 'Detach'])
        ->and($detached)->toBe([2, 3])
        ->and(($this->rows)($reloaded->refresh()))->toBe([1, 2]);
});

it("lists the first author's posts, associating and dissociating one in requests that replay the write", function (): void {
    $reloaded = ($this->related)('tables/author-posts', 'Author.posts');
    $preview = ($this->related)('tables/author-posts', 'Author.posts');
    $listed = ($this->rows)($reloaded);
    $triggers = ($this->triggers)($reloaded, 'associate', 'dissociate');

    $associateModal = ($this->modal)(($this->mount)($preview, 'associate'));
    $associated = ($this->rows)($preview->set('mountedActionsData.0', ['recordId' => '2'])->call('callMountedAction')->refresh());

    $dissociateModal = ($this->modal)(($this->mount)($preview, 'dissociate', '1'));
    $dissociated = ($this->rows)($preview->call('callMountedAction')->refresh());

    expect($listed)->toBe([1, 5, 9])
        ->and($triggers)->toBe(['Associate', 'Dissociate'])
        ->and($associateModal)->toBe(['heading' => 'Associate Post', 'options' => [
            '7 Doctrine queries that stay fast',
            '11 Forms and validation',
            '3 Mapping entities with Doctrine',
            '8 Pest for PHP developers',
            '10 Relations between entities',
            '12 Shipping a Symfony application',
            '4 Testing a Symfony application',
            '2 Twig templates in depth',
            '6 Writing reusable Twig components',
        ], 'submit' => 'Associate'])
        ->and($associated)->toBe([1, 2, 5, 9])
        ->and($dissociateModal)->toBe(['heading' => 'Dissociate Getting started with Symfony', 'options' => [], 'submit' => 'Dissociate'])
        ->and($dissociated)->toBe([2, 5, 9])
        ->and(($this->rows)($reloaded->refresh()))->toBe([1, 5, 9]);
});

it('refuses a relationship that names no to-many association of a fixture entity with a client error', function (): void {
    expect(fn() => $this->createLiveComponent('Docs:TableExample', ['example' => 'tables/post-tags', 'relationship' => 'Post.author'])->render())
        ->toThrow(BadRequestHttpException::class);
});
