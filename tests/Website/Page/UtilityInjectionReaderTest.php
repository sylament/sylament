<?php

declare(strict_types=1);

use Doctrine\ORM\QueryBuilder;
use Sylament\Actions\Action;
use Sylament\Actions\ActionGroup;
use Sylament\Actions\AssociateAction;
use Sylament\Actions\AttachAction;
use Sylament\Actions\CreateAction;
use Sylament\Actions\EditAction;
use Sylament\Actions\ReplicateAction;
use Sylament\Forms\Components\CheckboxList;
use Sylament\Forms\Components\FileUpload;
use Sylament\Forms\Components\Repeater;
use Sylament\Forms\Components\Select;
use Sylament\Forms\Components\TextInput;
use Sylament\Forms\Uploads\TemporaryUploads;
use Sylament\Notifications\Delivery\SessionNotifications;
use Sylament\Notifications\Notification;
use Sylament\Panels\Resources\RelationManagers\RelationGroup;
use Sylament\Schemas\Components\Group as LayoutGroup;
use Sylament\Schemas\Components\Section;
use Sylament\Schemas\Components\Tabs;
use Sylament\Schemas\Components\Tabs\Tab;
use Sylament\Schemas\Components\Wizard;
use Sylament\Schemas\Components\Wizard\Step;
use Sylament\Schemas\Schema;
use Sylament\Support\Authorization\DenyResponse;
use Sylament\Support\Evaluation\ClosureParameter;
use Sylament\Support\Filesystem\FilesystemRegistry;
use Sylament\Tables\Columns\Column;
use Sylament\Tables\Columns\IconColumn;
use Sylament\Tables\Columns\ImageColumn;
use Sylament\Tables\Columns\Summarizers\Sum;
use Sylament\Tables\Columns\Summarizers\Summarizer;
use Sylament\Tables\Columns\Summarizers\Values;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Columns\TextInputColumn;
use Sylament\Tables\Concerns\HasTable;
use Sylament\Tables\Contracts\InteractsWithTable;
use Sylament\Tables\Filters\Filter;
use Sylament\Tables\Grouping\Group;
use Sylament\Tables\Table;
use Sylament\Tests\Fixtures\Actions\InjectedNamesForm;
use Sylament\Tests\Fixtures\Actions\SchemaModalHost;
use Sylament\Tests\Fixtures\Entity\Garden;
use Sylament\Tests\Fixtures\Entity\Larder;
use Sylament\Tests\Fixtures\Entity\LarderJar;
use Sylament\Tests\Fixtures\Entity\Plant;
use Sylament\Tests\Fixtures\Entity\Product;
use Sylament\Tests\Fixtures\Entity\Seedling;
use Sylament\Tests\Fixtures\Forms\FileUploadFixtures;
use Sylament\Tests\Fixtures\Forms\KeyValueRowsHost;
use Sylament\Tests\Fixtures\Forms\SelectOptionActionForm;
use Sylament\Tests\Fixtures\Panels\Resources\Pages\EditGarden;
use Sylament\Tests\Fixtures\Schemas\Record\CatalogueCard;
use Sylament\Tests\Fixtures\Schemas\RecordMappingHost;
use Sylament\Tests\Fixtures\Schemas\UnnamedSchemaHost;
use Sylament\Tests\Fixtures\Tables\AssociableRelationTable;
use Sylament\Tests\Fixtures\Tables\AttachableRelationTable;
use Sylament\Tests\Fixtures\Tables\InjectingProductTable;
use Sylament\Tests\Fixtures\Tables\SummarizerMountHost;
use Sylament\Tests\Infrastructure\WorkerDirectory;
use Sylament\Website\CompileError;
use Sylament\Website\Page\Tag;
use Sylament\Website\Page\UtilityExtra;
use Sylament\Website\Page\UtilityInjectionReader;
use Sylament\Website\Page\UtilityName;
use Sylament\Website\Page\UtilitySet;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Flash\FlashBag;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\RateLimiter\Exception\RateLimitExceededException;
use Symfony\Component\RateLimiter\RateLimit;

const SOURCE_DATA = <<<'YAML'
    sets:
      field:
        title: Names a field's closure can take
        names:
          - name: state
            type: mixed
            description: The state.
          - name: record
            type: 'object|array|null'
            description: The record.
    extras:
      'Select::getSearchResultsUsing':
        class: Sylament\Forms\Components\Select
        names:
          - name: search
            type: string
            description: The search.
    YAML;

beforeEach(function (): void {
    $this->sourceRoot = WorkerDirectory::path() . '/website/utility-injection-reader';
    $this->filesystem = new Filesystem();
    $this->filesystem->remove($this->sourceRoot);

    $this->write = fn(string $yaml) => $this->filesystem->dumpFile($this->sourceRoot . '/utility-injection.yaml', $yaml);
    $this->resolve = fn(array $attributes): UtilitySet => new UtilityInjectionReader()->resolve($this->sourceRoot, new Tag('UtilityInjection', $attributes, 7), 'forms/select.md');
});

it("reads a set's title and names", function (): void {
    ($this->write)(SOURCE_DATA);

    expect(($this->resolve)(['set' => 'field']))->toEqual(new UtilitySet("Names a field's closure can take", [
        new UtilityName('state', 'mixed', 'The state.'),
        new UtilityName('record', 'object|array|null', 'The record.'),
    ]));
});

it("puts an extra's names before the set's and carries the method it adds them to", function (): void {
    ($this->write)(SOURCE_DATA);

    $set = ($this->resolve)(['set' => 'field', 'extras' => 'Select::getSearchResultsUsing']);

    expect(array_map(static fn(UtilityName $name): string => $name->name, $set->names))->toBe(['search', 'state', 'record'])
        ->and($set->title)->toBe("Names a field's closure can take")
        ->and($set->method)->toBe('getSearchResultsUsing');
});

it('shows a set name an extra redefines once, as the extra defines it', function (): void {
    ($this->write)(<<<'YAML'
        sets:
          field:
            title: Names a field's closure can take
            names:
              - { name: state, type: mixed, description: The state. }
              - { name: record, type: 'object|array|null', description: The record. }
        extras:
          'Field::dehydrateStateUsing':
            class: Sylament\Forms\Components\Field
            names:
              - { name: state, type: mixed, description: The state to dehydrate. }
        YAML);

    expect(($this->resolve)(['set' => 'field', 'extras' => 'Field::dehydrateStateUsing'])->names)->toEqual([
        new UtilityName('state', 'mixed', 'The state to dehydrate.'),
        new UtilityName('record', 'object|array|null', 'The record.'),
    ]);
});

it('names no method for a set without extras', function (): void {
    ($this->write)(SOURCE_DATA);

    expect(($this->resolve)(['set' => 'field'])->method)->toBeNull();
});

it('reads the top-level keys in either order', function (): void {
    ($this->write)("extras: {}\n" . mb_substr(SOURCE_DATA, 0, mb_strpos(SOURCE_DATA, 'extras:')));

    expect(array_keys(new UtilityInjectionReader()->sets($this->sourceRoot)))->toBe(['field']);
});

it('parses the file once for every tag of a source root', function (): void {
    ($this->write)(SOURCE_DATA);
    $reader = new UtilityInjectionReader();
    $first = $reader->resolve($this->sourceRoot, new Tag('UtilityInjection', ['set' => 'field'], 7), 'forms/select.md');

    $this->filesystem->remove($this->sourceRoot . '/utility-injection.yaml');

    expect($reader->resolve($this->sourceRoot, new Tag('UtilityInjection', ['set' => 'field'], 9), 'forms/select.md'))->toEqual($first);
});

it('lists every set and extras the file defines', function (): void {
    ($this->write)(SOURCE_DATA);
    $reader = new UtilityInjectionReader();

    expect(array_keys($reader->sets($this->sourceRoot)))->toBe(['field'])
        ->and($reader->extras($this->sourceRoot))->toEqual(['Select::getSearchResultsUsing' => new UtilityExtra(Select::class, [new UtilityName('search', 'string', 'The search.')])]);
});

it('fails at the tag naming a set or extras the file does not define', function (array $attributes, string $message): void {
    ($this->write)(SOURCE_DATA);

    expect(fn(): UtilitySet => ($this->resolve)($attributes))->toThrow(CompileError::class, 'forms/select.md:7: ' . $message);
})->with([
    'an unknown set' => [['set' => 'fields'], 'unknown utility injection set "fields"; utility-injection.yaml defines field'],
    'unknown extras' => [['set' => 'field', 'extras' => 'Select::getSearchResultUsing'], 'unknown utility injection extras "Select::getSearchResultUsing"; utility-injection.yaml defines Select::getSearchResultsUsing'],
]);

it('fails naming the data file and the entry when it is missing or malformed', function (?string $yaml, string $message): void {
    if ($yaml !== null) {
        ($this->write)($yaml);
    }

    expect(fn(): UtilitySet => ($this->resolve)(['set' => 'field']))->toThrow(CompileError::class, 'utility-injection.yaml:1: ' . $message);
})->with([
    'no file' => [null, 'the file is missing'],
    'a list' => ["- field\n", 'the file must be a map of sets and extras'],
    'a third key' => ["sets: {}\nextras: {}\nmore: {}\n", 'the file must be a map of sets and extras'],
    'sets that are no map' => ["sets: field\nextras: {}\n", 'sets: must be a map of sets'],
    'a set that is no map' => ["sets:\n  field: T\nextras: {}\n", 'sets.field: must be a map of title and names'],
    'a set with another key' => ["sets:\n  field:\n    title: T\n    names: []\n    more: x\nextras: {}\n", 'sets.field.more: is no key of a set'],
    'no title' => ["sets:\n  field:\n    names: []\nextras: {}\n", 'sets.field.title: needs a non-empty string'],
    'no names' => ["sets:\n  field:\n    title: T\n    names: []\nextras: {}\n", 'sets.field.names: needs a non-empty list'],
    'a name that is no map' => ["sets:\n  field:\n    title: T\n    names:\n      - state\nextras: {}\n", 'sets.field.names.0: must be a map of name, type and description'],
    'a name with its dollar' => ["sets:\n  field:\n    title: T\n    names:\n      - { name: '\$state', type: mixed, description: D }\nextras: {}\n", 'sets.field.names.0.name: needs a name without its $'],
    'a third name without a type' => ["sets:\n  field:\n    title: T\n    names:\n      - { name: a, type: mixed, description: D }\n      - { name: b, type: mixed, description: D }\n      - { name: state, description: D }\nextras: {}\n", 'sets.field.names.2.type: needs a non-empty string'],
    'a name with another key' => ["sets:\n  field:\n    title: T\n    names:\n      - { name: state, type: mixed, description: D, more: x }\nextras: {}\n", 'sets.field.names.0.more: is no key of a name'],
    'extras that are no map' => ["sets: {}\nextras: x\n", 'extras: must be a map of extras'],
    'extras of no method' => ["sets: {}\nextras:\n  Select:\n    class: Sylament\\Forms\\Components\\Select\n    names: []\n", 'extras.Select: the id must be <ShortClass>::<method>'],
    'extras of no class' => ["sets: {}\nextras:\n  'Select::x':\n    class: Nope\n    names: []\n", 'extras.Select::x.class: needs the name of an existing class'],
    'extras without names' => ["sets: {}\nextras:\n  'Select::getSearchResultsUsing':\n    class: Sylament\\Forms\\Components\\Select\n", 'extras.Select::getSearchResultsUsing.names: needs a non-empty list'],
]);

describe('the data file of the docs', function (): void {
    beforeEach(function (): void {
        // The names below are components, so the container must be up before one is made.
        $this::getContainer();
        $this->docs = dirname(__DIR__, 3) . '/docs/public';
        $this->type = static function (string $type, mixed $value): bool {
            foreach (explode('|', mb_ltrim($type, '?')) as $part) {
                $matches = match ($part) {
                    'mixed' => true,
                    'null' => $value === null,
                    'int' => is_int($value),
                    'string' => is_string($value),
                    'bool' => is_bool($value),
                    'array' => is_array($value),
                    'object' => is_object($value),
                    default => is_object($value) && array_any([$value::class, ...class_parents($value), ...class_implements($value)], static fn(string $class): bool => str_ends_with('\\' . $class, '\\' . $part)),
                };

                if ($matches) {
                    return true;
                }
            }

            return str_starts_with($type, '?') && $value === null;
        };
    });

    it("resolves every name of every set through its context's own resolver, as a value of the type it lists", function (): void {
        // A closure parameter nothing resolves silently gets null when it is nullable or optional, so
        // evaluating a closure proves nothing: ask the resolver itself, which answers null for a name it does not know.
        $resolverOf = static function (object $object): Closure {
            $resolver = new ReflectionMethod($object, 'resolveClosureDependencyForEvaluation');

            return static fn(string $name): ?ClosureParameter => $resolver->invoke($object, $name, null);
        };
        // No placement of an action or a group knows every name, so a name is answered by the first object that resolves it to a value.
        $firstAnswerOf = static function (array $objects) use ($resolverOf): Closure {
            $resolvers = array_map($resolverOf, $objects);

            return static function (string $name) use ($resolvers): ?ClosureParameter {
                $answer = null;

                foreach ($resolvers as $resolve) {
                    $resolved = $resolve($name);
                    $answer = $resolved ?? $answer;

                    if ($resolved?->getValue() !== null) {
                        return $resolved;
                    }
                }

                return $answer;
            };
        };
        $table = static fn(): Table => Table::make(new SummarizerMountHost())
            ->columns([TextColumn::make('label')->summarize(Sum::make())])
            ->filters([Filter::make('sealed')])
            ->groups([Group::make('label')]);
        $drivers = [
            'field' => fn(): Closure => $resolverOf(new UnnamedSchemaHost()->getSchema()->getComponents()[0]),
            'layout' => fn(): Closure => $resolverOf(Schema::make(new UnnamedSchemaHost())->components([Section::make('Details')])->getComponents()[0]),
            'schema' => fn(): Closure => $resolverOf(new UnnamedSchemaHost()->getSchema()),
            // A schema action has no table or selection, and a table action has no schema.
            'action' => function () use ($firstAnswerOf): Closure {
                $inSchema = Schema::make(new InjectedNamesForm())
                    ->operation('edit')
                    ->statePath('data')
                    ->components([Section::make('Notes')->components([Action::make('probe')])])
                    ->getComponents()[0]->getChildSchema()->getComponents()[0];

                $this->seed($product = new Product('Jam'));
                $host = new InjectingProductTable($this->entityManager());
                $host->selectedTableRecordKeys = [(string) $product->id];

                $rowActions = $host->getTable()->getVisibleRecordActionsByRecordKey()[(string) $product->id];
                $onRow = array_find($rowActions, static fn(object $action): bool => $action instanceof Action && $action->getName() === 'inspect');
                $inBulk = $host->getTable()->getBulkAction('tally');

                return $firstAnswerOf([$inSchema, $onRow, $inBulk]);
            },
            // A group has no selection, so a schema's group and a row's are enough; the schema's answers first,
            // since a row's group throws for `$schemaGet`.
            'action-group' => function () use ($firstAnswerOf): Closure {
                $inSchema = Schema::make(new InjectedNamesForm())
                    ->operation('edit')
                    ->statePath('data')
                    ->components([Section::make('Notes')->components([ActionGroup::make([Action::make('copy')])])])
                    ->getComponents()[0]->getChildSchema()->getComponents()[0];

                $this->seed($product = new Product('Fig'));
                $host = new InjectingProductTable($this->entityManager());
                $host->getTable()->pushRecordActions([ActionGroup::make([Action::make('copy')])]);
                $onRow = array_find($host->getTable()->getVisibleRecordActionsByRecordKey()[(string) $product->id], static fn(object $action): bool => $action instanceof ActionGroup);

                return $firstAnswerOf([$inSchema, $onRow]);
            },
            'table' => fn(): Closure => $resolverOf($table()),
            'column' => fn(): Closure => $resolverOf($table()->getColumn('label')),
            'filter' => fn(): Closure => $resolverOf($table()->getFilter('sealed')),
            'group' => fn(): Closure => $resolverOf($table()->getGroup('label')),
            'summarizer' => fn(): Closure => $resolverOf($table()->getColumn('label')->getSummarizers()[0]->query($this->entityManager()->createQueryBuilder()->select('jar')->from(LarderJar::class, 'jar'))),
            // A list page hands its active tab's closure the query by name as it lists the records, never through the tab's resolver,
            // so the driver runs that call and answers what the closure received.
            'list-tab' => function (): Closure {
                $received = [];
                Tab::make('Sealed')
                    ->query(static function (mixed $query) use (&$received): void {
                        $received = ['query' => $query];
                    })
                    ->modifyQuery($this->entityManager()->createQueryBuilder()->select('jar')->from(LarderJar::class, 'jar'));

                return static fn(string $name): ?ClosureParameter => array_key_exists($name, $received) ? ClosureParameter::make($received[$name]) : null;
            },
            // An edit page hands a group its record and its class before it asks the group for anything.
            'relation-group' => fn(): Closure => $resolverOf(RelationGroup::make('Planting', [])->ownerRecord(new Garden('Kew'))->pageClass(EditGarden::class)),
        ];
        $sets = new UtilityInjectionReader()->sets($this->docs);

        expect($sets)->not->toBe([]);

        foreach ($sets as $id => $set) {
            expect(array_key_exists($id, $drivers))->toBeTrue("no driver resolves the names of the set \"{$id}\": add one here");
            $resolve = $drivers[$id]();

            foreach ($set->names as $name) {
                $resolved = $resolve($name->name);

                expect($resolved)->toBeInstanceOf(ClosureParameter::class, "the set \"{$id}\" lists \${$name->name}, which its resolver does not know");
                expect(($this->type)($name->type, $resolved?->getValue()))->toBeTrue("\${$name->name} of the set \"{$id}\" is listed as {$name->type}, but resolves to " . get_debug_type($resolved?->getValue()));
            }
        }
    });

    it('hands every name of every extras to the closure of the method it names, as a value of the type it lists', function (): void {
        // An option action runs its closures only once mounted on a live host, so the tester hydrates one in
        // this process, where the driver swaps its own closure in before mounting and calling the action.
        $optionSelect = function (): array {
            $host = $this->createLiveComponent(SelectOptionActionForm::class)->component();
            $host->data = ['plant' => 'fern'];

            return [$host, $host->getSchemaComponent('form.plant')];
        };
        // A key-value field's actions are mounted the same way, on a row that the delete and reorder arguments name.
        $keyValuePairs = function (): array {
            $host = $this->createLiveComponent(KeyValueRowsHost::class)->component();
            $host->data['pairs'] = [['key' => 'color', 'value' => 'red']];

            return [$host, $host->getSchemaComponent('form.pairs')];
        };
        // A file field lists its stored files, reading each one's metadata off the storage, so the path its state holds is written there first.
        $storedAttachment = function (FileUpload $attachment): FileUpload {
            $this::getContainer()->get(FilesystemRegistry::class)->get('primary.storage')->write('attachments/report.pdf', 'Quarterly figures');
            $host = new RecordMappingHost();
            [$field] = $host->mapping($attachment->storeFileNamesIn('attachmentName'))->getComponents();
            $host->data = ['attachment' => ['a' => 'attachments/report.pdf'], 'attachmentName' => 'Q3 report.pdf'];

            return $field;
        };
        // A new upload sits in the state as the token of a file the temporary store holds, which the field stores as the form is submitted.
        $newAttachment = function (FileUpload $attachment): void {
            $upload = $this::getContainer()->get(TemporaryUploads::class)->store(FileUploadFixtures::file('pixel.png', 'Photo.png'), 'data.attachment');
            $host = $this->validatingRecordMappingHost();
            $host->data = ['attachment' => ['a' => $upload->getToken()]];
            $host->mapping($attachment)->getState();
        };
        // A repeater builds its actions, running every modifier, and asks each item's label and collapsed state as it renders.
        $repeaterLines = function (Repeater $lines): void {
            $this->renderSchemaComponent($lines->components([TextInput::make('name')]), ['lines' => ['a' => ['name' => 'Ada']]]);
        };
        $repeaterAction = static function (string $method) use ($repeaterLines): array {
            $received = [];
            $repeaterLines(Repeater::make('lines')->{$method}(static function (mixed $action) use (&$received): void {
                $received = ['action' => $action];
            }));

            return $received;
        };
        // A relationship repeater runs its fill callback as the schema fills from the record, and its create and save callbacks as getData() maps the items back.
        $larderJars = function (Repeater $jars): array {
            $larder = new Larder('Cellar');
            $larder->addJar(new LarderJar('Plums'));
            $this->seed($larder);
            $larder = $this->reload($larder);
            $host = $this->validatingRecordMappingHost();

            return [$host, $host->mapping($jars->relationship()->components([TextInput::make('label')]))->record($larder)->fill($larder)];
        };
        // Tabs read each tab's badge color, icon, icon position and tooltip as they render it, handing each the badge they show.
        // `$badge` is typed string, so a badge that never arrived would throw rather than pass as null.
        $tabBadge = function (string $method): array {
            $received = [];
            $this->renderSchemaComponent(Tabs::make('Orders')->tabs([Tab::make('Open')->badge(3)->{$method}(static function (string $badge) use (&$received): void {
                $received = ['badge' => $badge];
            })]));

            return $received;
        };
        // `$badge` is typed string, so a badge that never arrived would throw rather than pass as null.
        $relationGroupTab = static function (string $method): array {
            $received = [];
            RelationGroup::make('Planting', [])->badge(2)->{$method}(static function (string $badge) use (&$received): void {
                $received = ['badge' => $badge];
            })->getTabComponent();

            return $received;
        };
        // A wizard builds its Next and Back actions, running each modifier, as it renders its footer.
        $wizardAction = function (string $method): array {
            $received = [];
            $this->renderSchemaComponent(Wizard::make([Step::make('Account'), Step::make('Review')])->{$method}(static function (mixed $action) use (&$received): void {
                $received = ['action' => $action];
            }));

            return $received;
        };
        // A table's query, search, sort and write closures run only in its host, so the driver hands a host built with
        // `new` the table to configure, sets the user's search or sort on its props and asks it for the rows or a write.
        $tableHost = static fn(Closure $tableUsing): InteractsWithTable => new class ($tableUsing) implements InteractsWithTable {
            use HasTable;

            public function __construct(private readonly Closure $tableUsing) {}

            public function table(Table $table): Table
            {
                return ($this->tableUsing)($table);
            }
        };
        $larders = fn(): QueryBuilder => $this->entityManager()->createQueryBuilder()->select('larder')->from(Larder::class, 'larder');
        // A cell asks each closure once per value it draws, so `$state` typed string fails when only the column's own
        // state, the list itself, arrives, and `$relatedRecord` typed by the record's class when none does.
        $jarCell = function (Column $column): void {
            $larder = new Larder('Pantry');
            $larder->addJar(new LarderJar('https://example.com/plum.png'));
            $larder->addJar(new LarderJar('https://example.com/fig.png'));
            $this->renderViewComponent($column->table(Table::make(new SummarizerMountHost()))->record($larder));
        };
        // An editable cell writes through the host's live action; a record whose name is null makes `$state` typed string
        // fail when only the column's own state arrives, and the `records()` lane writes through `updateStateUsing()`.
        $editedCell = static function (TextInputColumn $column) use ($tableHost): void {
            $tableHost(static fn(Table $table): Table => $table
                ->records(static fn(): array => [['__key' => 'pantry', 'name' => null]])
                ->columns([$column]))->updateTableColumnState('name', 'pantry', 'Pantry');
        };
        // A group's closures run only in a host grouped by it: the driver groups the larders by name in descending order,
        // as the user's choice would, then asks the host for the rows, their group headings or a group's summary query.
        $groupedLarders = function (Group $group) use ($tableHost, $larders): array {
            $this->seed($larder = new Larder('Cellar'));
            $host = $tableHost(static fn(Table $table): Table => $table->query($larders())->columns([TextColumn::make('name')])->groups([$group]));
            $host->tableGrouping = 'name:desc';

            return [$host, $larder];
        };
        // A table builds its grouping, column manager and filters actions, running each modifier, as its template asks for them.
        $tableAction = static function (string $method, string $getter): array {
            $received = [];
            Table::make(new SummarizerMountHost())->{$method}(static function (mixed $action) use (&$received): void {
                $received = ['action' => $action];
            })->{$getter}();

            return $received;
        };
        // A row's closures run as the table renders its rows, or as the host reorders or selects its records, so a driver
        // seeds a jar, configures a host that lists the jars, and renders its table or calls the host.
        $listedJars = function (Closure $configure) use ($tableHost): array {
            $this->seed($jar = new LarderJar('Plums'));
            $jars = $this->entityManager()->createQueryBuilder()->select('jar')->from(LarderJar::class, 'jar');

            return [$tableHost(static fn(Table $table): Table => $configure($table->query($jars)->columns([TextColumn::make('label')]))), $jar];
        };
        $renderedJars = function (Closure $configure) use ($listedJars): void {
            [$host] = $listedJars($configure);
            $this->renderViewComponent($host->getTable());
        };
        // A filter's query and indicator closures read the state the host applied, which the driver sets as the user's choice would.
        $activeFilter = static function (Filter $filter) use ($listedJars): InteractsWithTable {
            [$host] = $listedJars(static fn(Table $table): Table => $table->filters([$filter]));
            $host->tableFilters = ['sealed' => ['isActive' => true]];

            return $host;
        };
        // An action's form is built, filled, validated and handed to its closures only once the action is mounted on a
        // live host, so the driver caches the action it configures on a modal host built in this process, mounts it
        // and, given the form's values, calls it, with the arguments a footer button adds. A prebuilt action toasts
        // its success through the session, which the test process has none of, so its driver turns the toast off.
        $mountedOn = function (Action $action, ?array $data = null, array $arguments = []): void {
            $host = $this->createLiveComponent(SchemaModalHost::class)->component();
            $host->cacheAction($action);
            $host->mountAction($action->getName());

            if ($data !== null) {
                $host->mountedActionsData[0] = $data;
                $host->callMountedAction($arguments);
            }
        };
        // An attach or associate action sits in the header of a table over a relationship: the driver swaps its own
        // `using()` in on the host's action, then mounts it, picks a record and calls it.
        $relationTable = function (string $host, object $owner, string $relation, string $name, Closure $using, string $pick): void {
            $component = $this->createLiveComponent($host, $host::props($this->entityManager(), $owner, $relation))->component();
            $component->getTable()->getAction($name)->successNotification(null)->using($using);
            $component->mountAction($name, context: ['table' => true]);
            $component->mountedActionsData[0] = ['recordId' => $pick];
            $component->callMountedAction();
        };
        // Their options query runs on each search of their modal's select, so the driver sets its own on the host's
        // action and asks the action's record select for the options a typed search finds, with no modal mounted.
        $relationSearch = function (string $host, object $owner, string $relation, string $name, Closure $optionsQuery, string $search): void {
            $component = $this->createLiveComponent($host, $host::props($this->entityManager(), $owner, $relation))->component();
            $component->getTable()->getAction($name)->recordSelectOptionsQuery($optionsQuery)->getRecordSelect()->getSearchResults($search);
        };
        $drivers = [
            'Select::getSearchResultsUsing' => function (): array {
                $received = [];
                $select = Select::make('author')
                    ->options(['1' => 'Fern'])
                    ->searchable()
                    ->getSearchResultsUsing(static function (string $search) use (&$received): array {
                        $received = ['search' => $search];

                        return [];
                    });
                $select->getSearchResults('fern');

                return $received;
            },
            'Field::afterStateUpdated' => function (): array {
                $received = [];
                $host = $this->validatingRecordMappingHost();
                $host->mapping(TextInput::make('title')->afterStateUpdated(static function (string $old, string $oldRaw) use (&$received): void {
                    $received = ['old' => $old, 'oldRaw' => $oldRaw];
                }));
                $host->data = ['title' => 'Draft'];
                $host->persistOldState();
                $host->data = ['title' => 'Final'];
                $host->callAfterSchemaStateUpdated();

                return $received;
            },
            'Field::dehydrateStateUsing' => function (): array {
                $received = [];
                $host = $this->validatingRecordMappingHost();
                $host->data = ['title' => 'Draft'];
                $host->mapping(TextInput::make('title')->dehydrateStateUsing(static function (string $state) use (&$received): string {
                    $received = ['state' => $state];

                    return $state;
                }))->getState();

                return $received;
            },
            'Field::mutateDehydratedStateUsing' => function (): array {
                $received = [];
                $host = $this->validatingRecordMappingHost();
                $host->data = ['title' => 'Draft'];
                $host->mapping(TextInput::make('title')->mutateDehydratedStateUsing(static function (string $state) use (&$received): string {
                    $received = ['state' => $state];

                    return $state;
                }))->getState();

                return $received;
            },
            'Field::mutateStateForValidationUsing' => function (): array {
                $received = [];
                $host = $this->validatingRecordMappingHost();
                $host->data = ['title' => 'Draft'];
                $host->mapping(TextInput::make('title')->required()->mutateStateForValidationUsing(static function (string $state) use (&$received): string {
                    $received = ['state' => $state];

                    return $state;
                }))->getState();

                return $received;
            },
            // `$query` is typed mixed, so only its name fills it, never the QueryBuilder that unique() and exists() also hand over by type.
            'Field::unique' => function (): array {
                $received = [];
                $host = $this->validatingRecordMappingHost();
                $host->data = ['name' => 'Desk'];
                $host->mapping(TextInput::make('name')->unique(entity: Product::class, modifyQueryUsing: static function (mixed $query) use (&$received): void {
                    $received = ['query' => $query];
                }))->getState();

                return $received;
            },
            'Field::exists' => function (): array {
                $received = [];
                $this->seed(new Product('Lamp'));
                $host = $this->validatingRecordMappingHost();
                $host->data = ['name' => 'Lamp'];
                $host->mapping(TextInput::make('name')->exists(entity: Product::class, modifyQueryUsing: static function (mixed $query) use (&$received): void {
                    $received = ['query' => $query];
                }))->getState();

                return $received;
            },
            // A schema bound to a class builds the record it writes onto, or fills from the one handed over, while the field's own `$record` stays null.
            'Field::saveRelationshipsUsing' => function (): array {
                $received = [];
                $host = $this->validatingRecordMappingHost();
                $host->data = ['title' => 'Dune'];
                $host->mapping(TextInput::make('title')->saveRelationshipsUsing(static function (mixed $record, string $state) use (&$received): void {
                    $received = ['record' => $record, 'state' => $state];
                }))->record(CatalogueCard::class)->getData();

                return $received;
            },
            'Field::loadStateFromRelationshipsUsing' => function (): array {
                $received = [];
                $host = $this->validatingRecordMappingHost();
                $host->mapping(TextInput::make('title')->loadStateFromRelationshipsUsing(static function (mixed $record) use (&$received): string {
                    $received = ['record' => $record];

                    return 'Dune';
                }))->record(CatalogueCard::class)->fill(new CatalogueCard());

                return $received;
            },
            'Group::nullWhenBlank' => function (): array {
                $received = [];
                $host = $this->validatingRecordMappingHost();
                $host->data = ['author' => ['name' => 'Grace']];
                $host->mapping(LayoutGroup::make([TextInput::make('name')])->statePath('author')->nullWhenBlank(static function (array $state) use (&$received): bool {
                    $received = ['state' => $state];

                    return true;
                }))->record(new CatalogueCard())->getData();

                return $received;
            },
            'Select::disableOptionWhen' => function (): array {
                $received = [];
                [$select] = new RecordMappingHost()->mapping(
                    Select::make('status')
                        ->options(['draft' => 'Draft'])
                        ->disableOptionWhen(static function (int|string $value, mixed $label) use (&$received): bool {
                            $received = ['value' => $value, 'label' => $label];

                            return false;
                        }),
                )->getComponents();
                $select->getOptionsForJs();

                return $received;
            },
            // `$query` is typed mixed, so only its name fills it, never the QueryBuilder the scope also hands over by type.
            'Select::relationship' => function (): array {
                $received = [];
                [$select] = new RecordMappingHost()->mapping(
                    Select::make('garden')->relationship('garden', 'name', modifyQueryUsing: static function (mixed $query, string $search) use (&$received): void {
                        $received = ['query' => $query, 'search' => $search];
                    })->searchable(),
                )->record(Seedling::class)->getComponents();
                $select->getSearchResults('fe');

                return $received;
            },
            // A schema bound to a class leaves the field's own `$record` null, so only the option's entity fills it.
            'Select::getOptionLabelFromRecordUsing' => function (): array {
                $received = [];
                $this->seed(new Garden('Fern'));
                [$select] = new RecordMappingHost()->mapping(
                    Select::make('garden')->relationship('garden')->getOptionLabelFromRecordUsing(static function (mixed $record) use (&$received): string {
                        $received = ['record' => $record];

                        return 'Fern';
                    }),
                )->record(Seedling::class)->getComponents();
                $select->getOptions();

                return $received;
            },
            'Select::getOptionLabelUsing' => function (): array {
                $received = [];
                $host = new RecordMappingHost();
                [$select] = $host->mapping(Select::make('reviewer')->getOptionLabelUsing(static function (string $value) use (&$received): string {
                    $received = ['value' => $value];

                    return 'Ada Lovelace';
                }))->getComponents();
                $host->data = ['reviewer' => 'ada-lovelace'];
                $select->getOptionLabel();

                return $received;
            },
            'Select::getOptionLabelsUsing' => function (): array {
                $received = [];
                $host = new RecordMappingHost();
                [$select] = $host->mapping(Select::make('reviewers')->multiple()->getOptionLabelsUsing(static function (array $values) use (&$received): array {
                    $received = ['values' => $values];

                    return ['ada-lovelace' => 'Ada Lovelace'];
                }))->getComponents();
                $host->data = ['reviewers' => ['ada-lovelace']];
                $select->getOptionLabels();

                return $received;
            },
            'Select::createOptionUsing' => function () use ($optionSelect): array {
                $received = [];
                [$host, $select] = $optionSelect();
                $select->createOptionUsing(static function (array $data, mixed $schema, mixed $action) use (&$received): string {
                    $received = ['data' => $data, 'schema' => $schema, 'action' => $action];

                    return 'moss';
                });
                $host->mountAction('createOption', context: ['schemaComponent' => 'form.plant']);
                $host->mountedActionsData[0] = ['subject' => 'Sprout'];
                $host->callMountedAction();

                return $received;
            },
            'Select::updateOptionUsing' => function () use ($optionSelect): array {
                $received = [];
                [$host, $select] = $optionSelect();
                $select->updateOptionUsing(static function (array $data, mixed $schema, mixed $action) use (&$received): void {
                    $received = ['data' => $data, 'schema' => $schema, 'action' => $action];
                });
                $host->mountAction('editOption', context: ['schemaComponent' => 'form.plant']);
                $host->mountedActionsData[0] = ['subject' => 'Renamed'];
                $host->callMountedAction();

                return $received;
            },
            'Select::createOptionForm' => function () use ($optionSelect): array {
                $received = [];
                [$host, $select] = $optionSelect();
                $select->createOptionForm(static function (mixed $schema) use (&$received): array {
                    $received = ['schema' => $schema];

                    return [TextInput::make('subject')];
                });
                $host->mountAction('createOption', context: ['schemaComponent' => 'form.plant']);

                return $received;
            },
            'Select::editOptionForm' => function () use ($optionSelect): array {
                $received = [];
                [$host, $select] = $optionSelect();
                $select->editOptionForm(static function (mixed $schema) use (&$received): array {
                    $received = ['schema' => $schema];

                    return [TextInput::make('subject')];
                });
                $host->mountAction('editOption', context: ['schemaComponent' => 'form.plant']);

                return $received;
            },
            'Select::createOptionAction' => function () use ($optionSelect): array {
                $received = [];
                [$host, $select] = $optionSelect();
                $select->createOptionAction(static function (mixed $action) use (&$received): void {
                    $received = ['action' => $action];
                });
                $host->mountAction('createOption', context: ['schemaComponent' => 'form.plant']);

                return $received;
            },
            'Select::editOptionAction' => function () use ($optionSelect): array {
                $received = [];
                [$host, $select] = $optionSelect();
                $select->editOptionAction(static function (mixed $action) use (&$received): void {
                    $received = ['action' => $action];
                });
                $host->mountAction('editOption', context: ['schemaComponent' => 'form.plant']);

                return $received;
            },
            // The bulk-toggle links run in the browser and are never mounted, so the list builds their actions, and runs the closure, as it renders them.
            'CheckboxList::selectAllAction' => function (): array {
                $received = [];
                $this->renderSchemaComponent(CheckboxList::make('tags')->options(['fern' => 'Fern'])->bulkToggleable()->selectAllAction(static function (mixed $action) use (&$received): void {
                    $received = ['action' => $action];
                }));

                return $received;
            },
            'CheckboxList::deselectAllAction' => function (): array {
                $received = [];
                $this->renderSchemaComponent(CheckboxList::make('tags')->options(['fern' => 'Fern'])->bulkToggleable()->deselectAllAction(static function (mixed $action) use (&$received): void {
                    $received = ['action' => $action];
                }));

                return $received;
            },
            // A schema bound to a class leaves the field's own `$record` null, so only the option's entity fills it.
            'CheckboxList::getOptionDescriptionFromRecordUsing' => function (): array {
                $received = [];
                $this->seed(new Plant('Fern'));
                [$list] = new RecordMappingHost()->mapping(
                    CheckboxList::make('plants')->relationship('plants', 'name')->getOptionDescriptionFromRecordUsing(static function (mixed $record) use (&$received): string {
                        $received = ['record' => $record];

                        return 'Feathery fronds';
                    }),
                )->record(Garden::class)->getComponents();
                $list->getOptions();

                return $received;
            },
            'KeyValue::addAction' => function () use ($keyValuePairs): array {
                $received = [];
                [$host, $pairs] = $keyValuePairs();
                $pairs->addAction(static function (mixed $action) use (&$received): void {
                    $received = ['action' => $action];
                });
                $host->mountAction('add', context: ['schemaComponent' => 'form.pairs']);

                return $received;
            },
            'KeyValue::deleteAction' => function () use ($keyValuePairs): array {
                $received = [];
                [$host, $pairs] = $keyValuePairs();
                $pairs->deleteAction(static function (mixed $action) use (&$received): void {
                    $received = ['action' => $action];
                });
                $host->mountAction('delete', ['row' => 0], ['schemaComponent' => 'form.pairs']);

                return $received;
            },
            'KeyValue::reorderAction' => function () use ($keyValuePairs): array {
                $received = [];
                [$host, $pairs] = $keyValuePairs();
                $pairs->reorderAction(static function (mixed $action) use (&$received): void {
                    $received = ['action' => $action];
                });
                $host->mountAction('reorder', ['items' => [0]], ['schemaComponent' => 'form.pairs']);

                return $received;
            },
            'FileUpload::deleteUploadedFileUsing' => function () use ($storedAttachment): array {
                $received = [];
                $storedAttachment(FileUpload::make('attachment')->deleteUploadedFileUsing(static function (mixed $file) use (&$received): void {
                    $received = ['file' => $file];
                }))->deleteUploadedFile('a');

                return $received;
            },
            'FileUpload::getUploadedFileUsing' => function () use ($storedAttachment): array {
                $received = [];
                $storedAttachment(FileUpload::make('attachment')->getUploadedFileUsing(static function (mixed $file, mixed $storedFileNames) use (&$received): array {
                    $received = ['file' => $file, 'storedFileNames' => $storedFileNames];

                    return ['name' => 'Q3 report.pdf'];
                }))->getUploadedFiles();

                return $received;
            },
            'FileUpload::getOpenableFileUrlUsing' => function () use ($storedAttachment): array {
                $received = [];
                $storedAttachment(FileUpload::make('attachment')->openable()->getOpenableFileUrlUsing(static function (mixed $file, mixed $storedFileNames) use (&$received): string {
                    $received = ['file' => $file, 'storedFileNames' => $storedFileNames];

                    return '/reports/q3';
                }))->getUploadedFiles();

                return $received;
            },
            'FileUpload::getDownloadableFileUrlUsing' => function () use ($storedAttachment): array {
                $received = [];
                $storedAttachment(FileUpload::make('attachment')->downloadable()->getDownloadableFileUrlUsing(static function (mixed $file, mixed $storedFileNames) use (&$received): string {
                    $received = ['file' => $file, 'storedFileNames' => $storedFileNames];

                    return '/reports/q3/download';
                }))->getUploadedFiles();

                return $received;
            },
            'FileUpload::saveUploadedFileUsing' => function () use ($newAttachment): array {
                $received = [];
                $newAttachment(FileUpload::make('attachment')->saveUploadedFileUsing(static function (mixed $file) use (&$received): string {
                    $received = ['file' => $file];

                    return 'attachments/photo.png';
                }));

                return $received;
            },
            // The default store step names the file it writes through this closure.
            'FileUpload::getUploadedFileNameForStorageUsing' => function () use ($newAttachment): array {
                $received = [];
                $newAttachment(FileUpload::make('attachment')->getUploadedFileNameForStorageUsing(static function (mixed $file) use (&$received): string {
                    $received = ['file' => $file];

                    return 'photo.png';
                }));

                return $received;
            },
            'FileUpload::reorderUploadedFilesUsing' => function (): array {
                $received = [];
                $host = $this->validatingRecordMappingHost();
                $host->data = ['attachments' => ['a' => 'attachments/report.pdf', 'b' => 'attachments/summary.pdf']];
                $host->mapping(FileUpload::make('attachments')->multiple()->reorderable()->reorderUploadedFilesUsing(static function (array $rawState) use (&$received): array {
                    $received = ['rawState' => $rawState];

                    return $rawState;
                }))->getState();

                return $received;
            },
            // A form bound to no record holds no path of its own, so the submitted one reaches the closure.
            'FileUpload::preventFilePathTampering' => function (): array {
                $received = [];
                $host = $this->validatingRecordMappingHost();
                $host->data = ['attachment' => ['a' => 'templates/invoice.pdf']];
                $host->mapping(FileUpload::make('attachment')->preventFilePathTampering(allowFilePathUsing: static function (mixed $file) use (&$received): bool {
                    $received = ['file' => $file];

                    return true;
                }))->getState();

                return $received;
            },
            'Repeater::itemLabel' => function () use ($repeaterLines): array {
                $received = [];
                $repeaterLines(Repeater::make('lines')->itemLabel(static function (mixed $state, mixed $item, mixed $key, mixed $index) use (&$received): string {
                    $received = ['state' => $state, 'item' => $item, 'key' => $key, 'index' => $index];

                    return 'Line';
                }));

                return $received;
            },
            'Repeater::collapsed' => function () use ($repeaterLines): array {
                $received = [];
                $repeaterLines(Repeater::make('lines')->collapsed(static function (mixed $item) use (&$received): bool {
                    $received = ['item' => $item];

                    return true;
                }));

                return $received;
            },
            'Repeater::addAction' => static fn(): array => $repeaterAction('addAction'),
            'Repeater::addBetweenAction' => static fn(): array => $repeaterAction('addBetweenAction'),
            'Repeater::cloneAction' => static fn(): array => $repeaterAction('cloneAction'),
            'Repeater::collapseAction' => static fn(): array => $repeaterAction('collapseAction'),
            'Repeater::collapseAllAction' => static fn(): array => $repeaterAction('collapseAllAction'),
            'Repeater::deleteAction' => static fn(): array => $repeaterAction('deleteAction'),
            'Repeater::expandAction' => static fn(): array => $repeaterAction('expandAction'),
            'Repeater::expandAllAction' => static fn(): array => $repeaterAction('expandAllAction'),
            'Repeater::moveDownAction' => static fn(): array => $repeaterAction('moveDownAction'),
            'Repeater::moveUpAction' => static fn(): array => $repeaterAction('moveUpAction'),
            'Repeater::reorderAction' => static fn(): array => $repeaterAction('reorderAction'),
            'Repeater::mutateRelationshipDataBeforeFillUsing' => function () use ($larderJars): array {
                $received = [];
                $larderJars(Repeater::make('jars')->mutateRelationshipDataBeforeFillUsing(static function (mixed $state) use (&$received): array {
                    $received = ['state' => $state];

                    return $state;
                }));

                return $received;
            },
            'Repeater::mutateRelationshipDataBeforeCreateUsing' => function () use ($larderJars): array {
                $received = [];
                [$host, $schema] = $larderJars(Repeater::make('jars')->mutateRelationshipDataBeforeCreateUsing(static function (mixed $state) use (&$received): array {
                    $received = ['state' => $state];

                    return $state;
                }));
                $host->data['jars']['added'] = ['label' => 'Figs'];
                $schema->getData();

                return $received;
            },
            // `$record` is typed mixed, so only its name fills it, never the child the save also hands over by its class.
            'Repeater::mutateRelationshipDataBeforeSaveUsing' => function () use ($larderJars): array {
                $received = [];
                [, $schema] = $larderJars(Repeater::make('jars')->mutateRelationshipDataBeforeSaveUsing(static function (mixed $state, mixed $record) use (&$received): array {
                    $received = ['state' => $state, 'record' => $record];

                    return $state;
                }));
                $schema->getData();

                return $received;
            },
            'Tab::badgeColor' => static fn(): array => $tabBadge('badgeColor'),
            'Tab::badgeIcon' => static fn(): array => $tabBadge('badgeIcon'),
            'Tab::badgeIconPosition' => static fn(): array => $tabBadge('badgeIconPosition'),
            'Tab::badgeTooltip' => static fn(): array => $tabBadge('badgeTooltip'),
            // A group hands its badge to these closures as it builds its tab, which the edit page asks for when it lists more than one registration.
            'RelationGroup::badgeColor' => static fn(): array => $relationGroupTab('badgeColor'),
            'RelationGroup::badgeTooltip' => static fn(): array => $relationGroupTab('badgeTooltip'),
            'RelationGroup::tab' => static function (): array {
                $received = [];
                RelationGroup::make('Planting', [])->tab(static function (mixed $tab) use (&$received): void {
                    $received = ['tab' => $tab];
                })->getTabComponent();

                return $received;
            },
            'Wizard::nextAction' => static fn(): array => $wizardAction('nextAction'),
            'Wizard::previousAction' => static fn(): array => $wizardAction('previousAction'),
            // Every nullable name gets a value from the host's search, sort and column search, so a name the closure
            // never received fails its non-nullable type rather than passing as null.
            'Table::records' => static function () use ($tableHost): array {
                $received = [];
                $records = static function (string $search, string $sortColumn, string $sortDirection, array $sort, int $page, int $recordsPerPage, array $columnSearches, array $filters) use (&$received): array {
                    $received = ['search' => $search, 'sortColumn' => $sortColumn, 'sortDirection' => $sortDirection, 'sort' => $sort, 'page' => $page, 'recordsPerPage' => $recordsPerPage, 'columnSearches' => $columnSearches, 'filters' => $filters];

                    return [];
                };
                $host = $tableHost(static fn(Table $table): Table => $table->records($records)->columns([TextColumn::make('name')->searchable(isIndividual: true)]));
                $host->tableSearch = 'plum';
                $host->tableSort = 'name:desc';
                $host->tableColumnSearches = ['name' => 'plum'];
                $host->getTableRecords();

                return $received;
            },
            'Table::modifyQueryUsing' => static function () use ($tableHost, $larders): array {
                $received = [];
                $scope = static function (mixed $query, bool $isResolvingRecord) use (&$received): void {
                    $received = ['query' => $query, 'isResolvingRecord' => $isResolvingRecord];
                };
                $tableHost(static fn(Table $table): Table => $table->query($larders())->columns([TextColumn::make('name')])->modifyQueryUsing($scope))->getTableRecords();

                return $received;
            },
            'Table::defaultSort' => static function () use ($tableHost, $larders): array {
                $received = [];
                $column = static function (mixed $query, string $direction) use (&$received): string {
                    $received = ['query' => $query, 'direction' => $direction];

                    return 'name';
                };
                $tableHost(static fn(Table $table): Table => $table->query($larders())->columns([TextColumn::make('name')])->defaultSort($column))->getTableRecords();

                return $received;
            },
            // A closure that returns the query it was handed adds no condition, so the search runs whatever it was given.
            'Table::searchable' => static function () use ($tableHost, $larders): array {
                $received = [];
                $constraint = static function (mixed $query, string $search) use (&$received): mixed {
                    $received = ['query' => $query, 'search' => $search];

                    return $query;
                };
                $host = $tableHost(static fn(Table $table): Table => $table->query($larders())->columns([TextColumn::make('name')])->searchable([$constraint]));
                $host->tableSearch = 'plum';
                $host->getTableRecords();

                return $received;
            },
            'Table::searchUsing' => static function () use ($tableHost, $larders): array {
                $received = [];
                $search = static function (mixed $query, string $search) use (&$received): void {
                    $received = ['query' => $query, 'search' => $search];
                };
                $host = $tableHost(static fn(Table $table): Table => $table->query($larders())->columns([TextColumn::make('name')->searchable()])->searchUsing($search));
                $host->tableSearch = 'plum';
                $host->getTableRecords();

                return $received;
            },
            'Column::sortable' => static function () use ($tableHost, $larders): array {
                $received = [];
                $order = static function (mixed $query, string $direction) use (&$received): void {
                    $received = ['query' => $query, 'direction' => $direction];
                };
                $host = $tableHost(static fn(Table $table): Table => $table->query($larders())->columns([TextColumn::make('name')->sortable(query: $order)]));
                $host->tableSort = 'name:desc';
                $host->getTableRecords();

                return $received;
            },
            'Column::searchable' => static function () use ($tableHost, $larders): array {
                $received = [];
                $constraint = static function (mixed $query, string $search) use (&$received): mixed {
                    $received = ['query' => $query, 'search' => $search];

                    return $query;
                };
                $host = $tableHost(static fn(Table $table): Table => $table->query($larders())->columns([TextColumn::make('name')->searchable(query: $constraint)]));
                $host->tableSearch = 'plum';
                $host->getTableRecords();

                return $received;
            },
            // The aggregate is read for the rows of the page, so the page needs one.
            'Column::counts' => function () use ($tableHost, $larders): array {
                $received = [];
                $larder = new Larder('Cellar');
                $larder->addJar(new LarderJar('Plums'));
                $this->seed($larder);
                $scope = static function (mixed $query, string $alias) use (&$received): void {
                    $received = ['query' => $query, 'alias' => $alias];
                };
                $tableHost(static fn(Table $table): Table => $table->query($larders())->columns([TextColumn::make('jars_count')->counts(['jars' => $scope])]))->getTableRecords();

                return $received;
            },
            'Column::url' => static function () use ($jarCell): array {
                $received = [];
                $jarCell(TextColumn::make('jars.label')->badge()->url(static function (string $state, LarderJar $relatedRecord) use (&$received): string {
                    $received = ['state' => $state, 'relatedRecord' => $relatedRecord];

                    return '/tags';
                }));

                return $received;
            },
            'Column::tooltip' => static function () use ($jarCell): array {
                $received = [];
                $jarCell(TextColumn::make('jars.label')->badge()->tooltip(static function (string $state, LarderJar $relatedRecord) use (&$received): string {
                    $received = ['state' => $state, 'relatedRecord' => $relatedRecord];

                    return 'Tags';
                }));

                return $received;
            },
            'TextColumn::formatStateUsing' => static function () use ($jarCell): array {
                $received = [];
                $jarCell(TextColumn::make('jars.label')->badge()->formatStateUsing(static function (string $state, LarderJar $relatedRecord) use (&$received): string {
                    $received = ['state' => $state, 'relatedRecord' => $relatedRecord];

                    return $state;
                }));

                return $received;
            },
            'TextColumn::color' => static function () use ($jarCell): array {
                $received = [];
                $jarCell(TextColumn::make('jars.label')->badge()->color(static function (string $state, LarderJar $relatedRecord) use (&$received): string {
                    $received = ['state' => $state, 'relatedRecord' => $relatedRecord];

                    return 'primary';
                }));

                return $received;
            },
            'TextColumn::icon' => static function () use ($jarCell): array {
                $received = [];
                $jarCell(TextColumn::make('jars.label')->badge()->icon(static function (string $state, LarderJar $relatedRecord) use (&$received): string {
                    $received = ['state' => $state, 'relatedRecord' => $relatedRecord];

                    return 'heroicons:check';
                }));

                return $received;
            },
            'TextColumn::iconColor' => static function () use ($jarCell): array {
                $received = [];
                $jarCell(TextColumn::make('jars.label')->badge()->icon('heroicons:check')->iconColor(static function (string $state, LarderJar $relatedRecord) use (&$received): string {
                    $received = ['state' => $state, 'relatedRecord' => $relatedRecord];

                    return 'primary';
                }));

                return $received;
            },
            'TextColumn::size' => static function () use ($jarCell): array {
                $received = [];
                $jarCell(TextColumn::make('jars.label')->badge()->size(static function (string $state, LarderJar $relatedRecord) use (&$received): string {
                    $received = ['state' => $state, 'relatedRecord' => $relatedRecord];

                    return 'sm';
                }));

                return $received;
            },
            'TextInputColumn::updateStateUsing' => static function () use ($editedCell): array {
                $received = [];
                $editedCell(TextInputColumn::make('name')->updateStateUsing(static function (string $state) use (&$received): void {
                    $received = ['state' => $state];
                }));

                return $received;
            },
            'TextInputColumn::beforeStateUpdated' => static function () use ($editedCell): array {
                $received = [];
                $editedCell(TextInputColumn::make('name')->updateStateUsing(static function (): void {})->beforeStateUpdated(static function (string $state) use (&$received): void {
                    $received = ['state' => $state];
                }));

                return $received;
            },
            'TextInputColumn::afterStateUpdated' => static function () use ($editedCell): array {
                $received = [];
                $editedCell(TextInputColumn::make('name')->updateStateUsing(static function (): void {})->afterStateUpdated(static function (string $state) use (&$received): void {
                    $received = ['state' => $state];
                }));

                return $received;
            },
            'IconColumn::icon' => static function () use ($jarCell): array {
                $received = [];
                $jarCell(IconColumn::make('jars.label')->icon(static function (string $state, LarderJar $relatedRecord) use (&$received): string {
                    $received = ['state' => $state, 'relatedRecord' => $relatedRecord];

                    return 'heroicons:check';
                }));

                return $received;
            },
            // An icon cell skips the color and size of a value that has no icon.
            'IconColumn::color' => static function () use ($jarCell): array {
                $received = [];
                $jarCell(IconColumn::make('jars.label')->icon('heroicons:check')->color(static function (string $state, LarderJar $relatedRecord) use (&$received): string {
                    $received = ['state' => $state, 'relatedRecord' => $relatedRecord];

                    return 'primary';
                }));

                return $received;
            },
            'IconColumn::size' => static function () use ($jarCell): array {
                $received = [];
                $jarCell(IconColumn::make('jars.label')->icon('heroicons:check')->size(static function (string $state, LarderJar $relatedRecord) use (&$received): string {
                    $received = ['state' => $state, 'relatedRecord' => $relatedRecord];

                    return 'sm';
                }));

                return $received;
            },
            // An image cell asks for the alt text once per image; a value that is a URL reaches no storage disk.
            'ImageColumn::alt' => static function () use ($jarCell): array {
                $received = [];
                $jarCell(ImageColumn::make('jars.label')->alt(static function (string $state, LarderJar $relatedRecord) use (&$received): string {
                    $received = ['state' => $state, 'relatedRecord' => $relatedRecord];

                    return 'Photo';
                }));

                return $received;
            },
            // `$record` is typed mixed, so only its name fills it, never the larder the group also hands over by its class.
            'Group::getTitleFromRecordUsing' => static function () use ($groupedLarders): array {
                $received = [];
                [$host] = $groupedLarders(Group::make('name')->getTitleFromRecordUsing(static function (string $column, mixed $record) use (&$received): string {
                    $received = ['column' => $column, 'record' => $record];

                    return 'Cellar';
                }));
                $host->getTableRecordGroupBoundaries();

                return $received;
            },
            'Group::getKeyFromRecordUsing' => static function () use ($groupedLarders): array {
                $received = [];
                [$host] = $groupedLarders(Group::make('name')->getKeyFromRecordUsing(static function (string $column, mixed $record) use (&$received): string {
                    $received = ['column' => $column, 'record' => $record];

                    return 'cellar';
                }));
                $host->getTableRecordGroupBoundaries();

                return $received;
            },
            'Group::getDescriptionFromRecordUsing' => static function () use ($groupedLarders): array {
                $received = [];
                [$host] = $groupedLarders(Group::make('name')->getDescriptionFromRecordUsing(static function (string $column, mixed $record, string $title) use (&$received): string {
                    $received = ['column' => $column, 'record' => $record, 'title' => $title];

                    return 'Below the stairs';
                }));
                $host->getTableRecordGroupBoundaries();

                return $received;
            },
            'Group::orderQueryUsing' => static function () use ($groupedLarders): array {
                $received = [];
                [$host] = $groupedLarders(Group::make('name')->orderQueryUsing(static function (string $column, string $direction, mixed $query) use (&$received): void {
                    $received = ['column' => $column, 'direction' => $direction, 'query' => $query];
                }));
                $host->getTableRecords();

                return $received;
            },
            // A group's summary row narrows the summarized records to the group of its last record on the page.
            'Group::scopeQueryUsing' => static function () use ($groupedLarders): array {
                $received = [];
                [$host, $larder] = $groupedLarders(Group::make('name')->scopeQueryUsing(static function (string $column, mixed $record, mixed $query) use (&$received): void {
                    $received = ['column' => $column, 'record' => $record, 'query' => $query];
                }));
                $host->getGroupedTableSummaryQuery($larder);

                return $received;
            },
            // `$key` is typed string, so a key that never arrived fails rather than passing as null.
            'Group::scopeQueryByKeyUsing' => static function () use ($groupedLarders): array {
                $received = [];
                [$host, $larder] = $groupedLarders(Group::make('name')->scopeQueryByKeyUsing(static function (string $column, string $key, mixed $query) use (&$received): void {
                    $received = ['column' => $column, 'key' => $key, 'query' => $query];
                }));
                $host->getGroupedTableSummaryQuery($larder);

                return $received;
            },
            'Table::groupRecordsTriggerAction' => static fn(): array => $tableAction('groupRecordsTriggerAction', 'getGroupRecordsTriggerAction'),
            // A values summary formats each distinct value on its own, so `$state` typed string fails when the list arrives.
            'Summarizer::formatStateUsing' => function (): array {
                $received = [];
                $this->seed(new LarderJar('Plums'), new LarderJar('Quinces'));
                $this->renderSummarizer(Values::make()->formatStateUsing(static function (string $state) use (&$received): string {
                    $received = ['state' => $state];

                    return $state;
                }), 'label');

                return $received;
            },
            'Summarizer::using' => function (): array {
                $received = [];
                $this->renderSummarizer(Summarizer::make()->using(static function (string $attribute, mixed $query) use (&$received): int {
                    $received = ['attribute' => $attribute, 'query' => $query];

                    return 0;
                }));

                return $received;
            },
            'Summarizer::query' => function (): array {
                $received = [];
                $this->renderSummarizer(Sum::make()->query(static function (string $attribute, mixed $query) use (&$received): void {
                    $received = ['attribute' => $attribute, 'query' => $query];
                }));

                return $received;
            },
            'Table::columnManagerTriggerAction' => static fn(): array => $tableAction('columnManagerTriggerAction', 'getColumnManagerTriggerAction'),
            'Table::columnManagerApplyAction' => static fn(): array => $tableAction('columnManagerApplyAction', 'getColumnManagerApplyAction'),
            // `$record` is typed mixed in every row closure, so only its name fills it, never the jar the table also hands over by its class.
            'Table::recordUrl' => static function () use ($renderedJars): array {
                $received = [];
                $url = static function (mixed $record) use (&$received): string {
                    $received = ['record' => $record];

                    return '/jars';
                };
                $renderedJars(static fn(Table $table): Table => $table->recordUrl($url));

                return $received;
            },
            'Table::openRecordUrlInNewTab' => static function () use ($renderedJars): array {
                $received = [];
                $condition = static function (mixed $record) use (&$received): bool {
                    $received = ['record' => $record];

                    return true;
                };
                $renderedJars(static fn(Table $table): Table => $table->recordUrl('/jars')->openRecordUrlInNewTab($condition));

                return $received;
            },
            // A row's link attributes are read only for a row that links somewhere.
            'Table::extraRecordLinkAttributes' => static function () use ($renderedJars): array {
                $received = [];
                $attributes = static function (mixed $record) use (&$received): array {
                    $received = ['record' => $record];

                    return ['data-jar' => 'plums'];
                };
                $renderedJars(static fn(Table $table): Table => $table->recordUrl('/jars')->extraRecordLinkAttributes($attributes));

                return $received;
            },
            'Table::recordAction' => static function () use ($renderedJars): array {
                $received = [];
                $action = static function (mixed $record) use (&$received): string {
                    $received = ['record' => $record];

                    return 'openJar';
                };
                $renderedJars(static fn(Table $table): Table => $table->recordAction($action));

                return $received;
            },
            'Table::recordClasses' => static function () use ($renderedJars): array {
                $received = [];
                $classes = static function (mixed $record) use (&$received): string {
                    $received = ['record' => $record];

                    return 'jar-row';
                };
                $renderedJars(static fn(Table $table): Table => $table->recordClasses($classes));

                return $received;
            },
            // The reorder handle of each row is labeled with the record's title while the user reorders the rows.
            'Table::recordTitle' => function () use ($listedJars): array {
                $received = [];
                $title = static function (mixed $record) use (&$received): string {
                    $received = ['record' => $record];

                    return 'Plums';
                };
                [$host] = $listedJars(static fn(Table $table): Table => $table->reorderable('position')->recordTitle($title));
                $host->isTableReordering = true;
                $this->renderViewComponent($host->getTable());

                return $received;
            },
            'Table::reorderRecordsTriggerAction' => static function () use ($renderedJars): array {
                $received = [];
                $trigger = static function (mixed $action, bool $isReordering) use (&$received): void {
                    $received = ['action' => $action, 'isReordering' => $isReordering];
                };
                $renderedJars(static fn(Table $table): Table => $table->reorderable('position')->reorderRecordsTriggerAction($trigger));

                return $received;
            },
            // The host writes the order the user dragged into the reorder column, between the two closures.
            'Table::beforeReordering' => static function () use ($listedJars): array {
                $received = [];
                $callback = static function (array $order) use (&$received): void {
                    $received = ['order' => $order];
                };
                [$host, $jar] = $listedJars(static fn(Table $table): Table => $table->reorderable('position')->beforeReordering($callback));
                $host->reorderTable([(string) $jar->id]);

                return $received;
            },
            'Table::afterReordering' => static function () use ($listedJars): array {
                $received = [];
                $callback = static function (array $order) use (&$received): void {
                    $received = ['order' => $order];
                };
                [$host, $jar] = $listedJars(static fn(Table $table): Table => $table->reorderable('position')->afterReordering($callback));
                $host->reorderTable([(string) $jar->id]);

                return $received;
            },
            'Table::checkIfRecordIsSelectableUsing' => static function () use ($listedJars): array {
                $received = [];
                $callback = static function (mixed $record) use (&$received): bool {
                    $received = ['record' => $record];

                    return true;
                };
                [$host] = $listedJars(static fn(Table $table): Table => $table->checkIfRecordIsSelectableUsing($callback));
                $host->getAllSelectableTableRecordKeys();

                return $received;
            },
            'Table::filtersTriggerAction' => static fn(): array => $tableAction('filtersTriggerAction', 'getFiltersTriggerAction'),
            'Table::filtersApplyAction' => static fn(): array => $tableAction('filtersApplyAction', 'getFiltersApplyAction'),
            'Table::filtersRemoveAllAction' => static fn(): array => $tableAction('filtersRemoveAllAction', 'getFiltersRemoveAllAction'),
            // `$state` names the same array as `$data`, so the driver takes `$data` alone, as the extras list it.
            'BaseFilter::query' => static function () use ($activeFilter): array {
                $received = [];
                $activeFilter(Filter::make('sealed')->query(static function (mixed $query, array $data) use (&$received): void {
                    $received = ['query' => $query, 'data' => $data];
                }))->getTableRecords();

                return $received;
            },
            'BaseFilter::baseQuery' => static function () use ($activeFilter): array {
                $received = [];
                $activeFilter(Filter::make('sealed')->baseQuery(static function (mixed $query, array $data) use (&$received): void {
                    $received = ['query' => $query, 'data' => $data];
                }))->getTableRecords();

                return $received;
            },
            'BaseFilter::indicateUsing' => static function () use ($activeFilter): array {
                $received = [];
                $activeFilter(Filter::make('sealed')->indicateUsing(static function (array $data) use (&$received): string {
                    $received = ['data' => $data];

                    return 'Sealed';
                }))->getTable()->getFilterIndicators();

                return $received;
            },
            // A plain filter's own indicator asks for its text while the filter is active.
            'BaseFilter::indicator' => static function () use ($activeFilter): array {
                $received = [];
                $activeFilter(Filter::make('sealed')->indicator(static function (array $data) use (&$received): string {
                    $received = ['data' => $data];

                    return 'Sealed only';
                }))->getTable()->getFilterIndicators();

                return $received;
            },
            // `$field` is typed mixed, so only its name fills it, never the checkbox the filter also hands over by its class.
            'BaseFilter::modifyFormFieldUsing' => static function (): array {
                $received = [];
                Table::make(new SummarizerMountHost())->filters([Filter::make('sealed')->modifyFormFieldUsing(static function (mixed $field) use (&$received): void {
                    $received = ['field' => $field];
                })])->getFiltersFormSchema();

                return $received;
            },
            // An action outside any schema answers the set's `$schema` with null, so `Schema $schema` throws when the
            // modal's form never arrived.
            'Action::action' => static function () use ($mountedOn): array {
                $received = [];
                $mountedOn(Action::make('publish')->schema([TextInput::make('title')])->action(static function (Schema $schema) use (&$received): void {
                    $received = ['schema' => $schema];
                }), ['title' => 'Draft']);

                return $received;
            },
            'Action::schema' => static function () use ($mountedOn): array {
                $received = [];
                $mountedOn(Action::make('publish')->schema(static function (mixed $schema) use (&$received): array {
                    $received = ['schema' => $schema];

                    return [TextInput::make('title')];
                }));

                return $received;
            },
            // `steps()` hands its closure the same names as `schema()`, which it sets.
            'Action::steps' => static function () use ($mountedOn): array {
                $received = [];
                $mountedOn(Action::make('onboard')->steps(static function (mixed $schema) use (&$received): array {
                    $received = ['schema' => $schema];

                    return [Step::make('Account')->components([TextInput::make('name')])];
                }));

                return $received;
            },
            'Action::fillForm' => static function () use ($mountedOn): array {
                $received = [];
                $mountedOn(Action::make('publish')->schema([TextInput::make('title')])->fillForm(static function (mixed $schema) use (&$received): array {
                    $received = ['schema' => $schema];

                    return ['title' => 'Draft'];
                }));

                return $received;
            },
            'Action::mountUsing' => static function () use ($mountedOn): array {
                $received = [];
                $mountedOn(Action::make('publish')->schema([TextInput::make('title')])->mountUsing(static function (Schema $schema) use (&$received): void {
                    $received = ['schema' => $schema];
                }));

                return $received;
            },
            'Action::mutateDataUsing' => static function () use ($mountedOn): array {
                $received = [];
                $mountedOn(Action::make('publish')->schema([TextInput::make('title')])->mutateDataUsing(static function (array $data) use (&$received): array {
                    $received = ['data' => $data];

                    return $data;
                }), ['title' => 'Draft']);

                return $received;
            },
            // The action itself answers `$action` too, so only the button's own action passes.
            'Action::modalSubmitAction' => static function (): array {
                $received = [];
                $publish = Action::make('publish')->requiresConfirmation()->modalSubmitAction(static function (mixed $action) use (&$received): void {
                    $received = ['action' => $action];
                });
                $publish->getModalSubmitAction();

                return array_filter($received, static fn(mixed $action): bool => $action !== $publish);
            },
            'Action::modalCancelAction' => static function (): array {
                $received = [];
                $publish = Action::make('publish')->requiresConfirmation()->modalCancelAction(static function (mixed $action) use (&$received): void {
                    $received = ['action' => $action];
                });
                $publish->getModalCancelAction();

                return array_filter($received, static fn(mixed $action): bool => $action !== $publish);
            },
            'Action::modifyWizardUsing' => static function () use ($mountedOn): array {
                $received = [];
                $mountedOn(Action::make('onboard')->steps([Step::make('Account')->components([TextInput::make('name')])])->modifyWizardUsing(static function (mixed $wizard) use (&$received): void {
                    $received = ['wizard' => $wizard];
                }));

                return $received;
            },
            // A notification left without a title is never sent, so these drivers need no session to send it to.
            'Action::successNotification' => static function (): array {
                $received = [];
                Action::make('publish')->successNotification(static function (mixed $notification) use (&$received): void {
                    $received = ['notification' => $notification];
                })->sendSuccessNotification();

                return $received;
            },
            'Action::failureNotification' => static function (): array {
                $received = [];
                Action::make('publish')->failureNotification(static function (mixed $notification, mixed $failureCount, mixed $isAll, mixed $successCount, mixed $totalCount, mixed $authorizationFailureMessages, mixed $missingAuthorizationFailureMessageCount, mixed $processingFailureMessages, mixed $failureMessages, mixed $missingProcessingFailureMessageCount) use (&$received): void {
                    $received = ['notification' => $notification, 'failureCount' => $failureCount, 'isAll' => $isAll, 'successCount' => $successCount, 'totalCount' => $totalCount, 'authorizationFailureMessages' => $authorizationFailureMessages, 'missingAuthorizationFailureMessageCount' => $missingAuthorizationFailureMessageCount, 'processingFailureMessages' => $processingFailureMessages, 'failureMessages' => $failureMessages, 'missingProcessingFailureMessageCount' => $missingProcessingFailureMessageCount];
                })->sendFailureNotification();

                return $received;
            },
            'Action::failureNotificationTitle' => static function (): array {
                $received = [];
                Action::make('publish')->failureNotificationTitle(static function (mixed $failureCount, mixed $isAll, mixed $successCount, mixed $totalCount, mixed $authorizationFailureMessages, mixed $missingAuthorizationFailureMessageCount, mixed $processingFailureMessages, mixed $failureMessages, mixed $missingProcessingFailureMessageCount) use (&$received): string {
                    $received = ['failureCount' => $failureCount, 'isAll' => $isAll, 'successCount' => $successCount, 'totalCount' => $totalCount, 'authorizationFailureMessages' => $authorizationFailureMessages, 'missingAuthorizationFailureMessageCount' => $missingAuthorizationFailureMessageCount, 'processingFailureMessages' => $processingFailureMessages, 'failureMessages' => $failureMessages, 'missingProcessingFailureMessageCount' => $missingProcessingFailureMessageCount];

                    return 'Not published';
                })->getFailureNotificationTitle();

                return $received;
            },
            'Action::failureNotificationBody' => static function (): array {
                $received = [];
                Action::make('publish')->failureNotificationBody(static function (mixed $failureCount, mixed $isAll, mixed $successCount, mixed $totalCount, mixed $authorizationFailureMessages, mixed $missingAuthorizationFailureMessageCount, mixed $processingFailureMessages, mixed $failureMessages, mixed $missingProcessingFailureMessageCount) use (&$received): string {
                    $received = ['failureCount' => $failureCount, 'isAll' => $isAll, 'successCount' => $successCount, 'totalCount' => $totalCount, 'authorizationFailureMessages' => $authorizationFailureMessages, 'missingAuthorizationFailureMessageCount' => $missingAuthorizationFailureMessageCount, 'processingFailureMessages' => $processingFailureMessages, 'failureMessages' => $failureMessages, 'missingProcessingFailureMessageCount' => $missingProcessingFailureMessageCount];

                    return 'Not published';
                })->getFailureNotificationBody();

                return $received;
            },
            // The message of a keyed report is evaluated when the body reads it, with the key's own count.
            'Action::reportBulkProcessingFailure' => static function (): array {
                $received = [];
                $action = Action::make('export');
                $action->reportBulkProcessingFailure('draft', static function (mixed $count, mixed $failureCount, mixed $isAll, mixed $total, mixed $totalCount) use (&$received): string {
                    $received = ['count' => $count, 'failureCount' => $failureCount, 'isAll' => $isAll, 'total' => $total, 'totalCount' => $totalCount];

                    return 'Drafts stay';
                });
                $action->getBulkProcessingFailureMessages();

                return $received;
            },
            'Action::reportCompleteBulkProcessingFailure' => static function (): array {
                $received = [];
                $action = Action::make('export');
                $action->reportCompleteBulkProcessingFailure('write', static function (mixed $count, mixed $failureCount, mixed $isAll, mixed $total, mixed $totalCount) use (&$received): string {
                    $received = ['count' => $count, 'failureCount' => $failureCount, 'isAll' => $isAll, 'total' => $total, 'totalCount' => $totalCount];

                    return 'The write failed';
                });
                $action->getBulkProcessingFailureMessages();

                return $received;
            },
            'DenyResponse::getMessageUsing' => static function (): array {
                $received = [];
                $denial = DenyResponse::make('published', 'Published posts stay.')->getMessageUsing(static function (mixed $count, mixed $failureCount, mixed $isAll, mixed $total, mixed $totalCount) use (&$received): string {
                    $received = ['count' => $count, 'failureCount' => $failureCount, 'isAll' => $isAll, 'total' => $total, 'totalCount' => $totalCount];

                    return 'Published posts stay.';
                });
                Action::make('delete')->getDenialMessage($denial, 2, 3);

                return $received;
            },
            // The denied records no message explains are counted by the bulk authorization, which a plain action never runs, so the count is set the way it sets it.
            'Action::missingBulkAuthorizationFailureNotificationMessage' => static function (): array {
                $received = [];
                $action = Action::make('delete')->missingBulkAuthorizationFailureNotificationMessage(static function (mixed $count, mixed $failureCount, mixed $isAll, mixed $total, mixed $totalCount) use (&$received): string {
                    $received = ['count' => $count, 'failureCount' => $failureCount, 'isAll' => $isAll, 'total' => $total, 'totalCount' => $totalCount];

                    return 'Some stay.';
                });
                new ReflectionProperty($action, 'bulkAuthorizationFailureWithoutMessageCount')->setValue($action, 2);
                $action->getFailureNotificationBody();

                return $received;
            },
            'Action::missingBulkProcessingFailureNotificationMessage' => static function (): array {
                $received = [];
                $action = Action::make('export')->missingBulkProcessingFailureNotificationMessage(static function (mixed $count, mixed $failureCount, mixed $isAll, mixed $total, mixed $totalCount) use (&$received): string {
                    $received = ['count' => $count, 'failureCount' => $failureCount, 'isAll' => $isAll, 'total' => $total, 'totalCount' => $totalCount];

                    return 'Some failed.';
                });
                $action->reportBulkProcessingFailure();
                $action->getFailureNotificationBody();

                return $received;
            },
            // A notification left without a title is never sent, so the closure answers one.
            'Action::unauthorizedNotification' => static function (): array {
                $received = [];
                Action::make('publish')->unauthorizedNotification(static function (mixed $notification, mixed $response) use (&$received): Notification {
                    $received = ['notification' => $notification, 'response' => $response];

                    return Notification::make();
                })->sendUnauthorizedNotification(DenyResponse::make('publish', 'Not yours.'));

                return $received;
            },
            'Action::unauthorizedNotificationTitle' => static function (): array {
                $received = [];
                Action::make('publish')->unauthorizedNotificationTitle(static function (mixed $response) use (&$received): string {
                    $received = ['response' => $response];

                    return 'Not yours';
                })->getUnauthorizedNotificationTitle(DenyResponse::make('publish', 'Not yours.'));

                return $received;
            },
            // The rate limit's notification is sent whatever the closure answers, so the driver gives it a session to send to.
            'Action::rateLimitedNotification' => function (): array {
                $received = [];
                $requests = $this::getContainer()->get(RequestStack::class);
                $this->assertInstanceOf(RequestStack::class, $requests);
                $request = new Request();
                $session = new Session(new MockArraySessionStorage());
                $bag = new FlashBag('_sylament_notifications');
                $bag->setName(SessionNotifications::BAG_NAME);
                $session->registerBag($bag);
                $request->setSession($session);
                $requests->push($request);

                try {
                    Action::make('publish')->rateLimitedNotification(static function (mixed $notification, mixed $exception, mixed $minutes, mixed $seconds) use (&$received): void {
                        $received = ['notification' => $notification, 'exception' => $exception, 'minutes' => $minutes, 'seconds' => $seconds];
                    })->sendRateLimitedNotification(new RateLimitExceededException(new RateLimit(0, new DateTimeImmutable('+90 seconds'), false, 1)));
                } finally {
                    $requests->pop();
                }

                return $received;
            },
            'Action::rateLimitedNotificationTitle' => static function (): array {
                $received = [];
                Action::make('publish')->rateLimitedNotificationTitle(static function (mixed $exception, mixed $minutes, mixed $seconds) use (&$received): string {
                    $received = ['exception' => $exception, 'minutes' => $minutes, 'seconds' => $seconds];

                    return 'Slow down';
                })->getRateLimitedNotificationTitle(new RateLimitExceededException(new RateLimit(0, new DateTimeImmutable('+90 seconds'), false, 1)));

                return $received;
            },
            // The action binds no record, so only the record handed over fills `$record`.
            'Action::recordTitle' => static function (): array {
                $received = [];
                Action::make('rename')->recordTitle(static function (mixed $record) use (&$received): string {
                    $received = ['record' => $record];

                    return 'Jam';
                })->getRecordTitle(new Product('Jam'));

                return $received;
            },
            // `EditAction`, `ViewAction` and `ReplicateAction` compose the hook, `Action` does not; the edit fills its form through it as it mounts.
            'EditAction::mutateRecordDataUsing' => function () use ($mountedOn): array {
                $received = [];
                $this->seed($product = new Product('Jam'));
                $mountedOn(EditAction::make()->record($product)->schema([TextInput::make('name')])->mutateRecordDataUsing(static function (array $data) use (&$received): array {
                    $received = ['data' => $data];

                    return $data;
                }));

                return $received;
            },
            'CreateAction::using' => static function () use ($mountedOn): array {
                $received = [];
                $mountedOn(CreateAction::make()->recordClass(Product::class)->schema([TextInput::make('name')])->successNotification(null)->using(static function (mixed $recordClass, mixed $schema) use (&$received): Product {
                    $received = ['recordClass' => $recordClass, 'schema' => $schema];

                    return new Product('Fig');
                }), ['name' => 'Fig']);

                return $received;
            },
            'EditAction::using' => function () use ($mountedOn): array {
                $received = [];
                $this->seed($product = new Product('Jam'));
                $mountedOn(EditAction::make()->record($product)->schema([TextInput::make('name')])->successNotification(null)->using(static function (mixed $record, mixed $schema) use (&$received): void {
                    $received = ['record' => $record, 'schema' => $schema];
                }), ['name' => 'Fig']);

                return $received;
            },
            // The replicate's form is optional, so `Schema` typing makes a form that never arrived throw rather than pass as null.
            'ReplicateAction::using' => function () use ($mountedOn): array {
                $received = [];
                $this->seed($product = new Product('Jam'));
                $mountedOn(ReplicateAction::make()->record($product)->schema([TextInput::make('name')])->successNotification(null)->using(static function (mixed $record, Schema $schema) use (&$received): void {
                    $received = ['record' => $record, 'schema' => $schema];
                }), ['name' => 'Jam copy']);

                return $received;
            },
            'AttachAction::using' => function () use ($relationTable): array {
                $received = [];
                $this->seed($kew = new Garden('Kew'), $basil = new Plant('Basil'));
                $relationTable(AttachableRelationTable::class, $kew, 'plants', 'attach', static function (mixed $relationship, mixed $records) use (&$received): void {
                    $received = ['relationship' => $relationship, 'records' => $records];
                }, (string) $basil->id);

                return $received;
            },
            'AssociateAction::using' => function () use ($relationTable): array {
                $received = [];
                $this->seed($kew = new Garden('Kew'), $nettle = new Seedling('Nettle'));
                $relationTable(AssociableRelationTable::class, $kew, 'seedlings', 'associate', static function (mixed $relationship) use (&$received): void {
                    $received = ['relationship' => $relationship];
                }, (string) $nettle->id);

                return $received;
            },
            // `$select` is typed mixed, so only its name fills it.
            'AttachAction::recordSelect' => static function (): array {
                $received = [];
                AttachAction::make()->recordSelect(static function (mixed $select) use (&$received): void {
                    $received = ['select' => $select];
                })->getRecordSelect();

                return $received;
            },
            // `$search` typed string proves a search hands over its text; the other callers hand over null.
            'AttachAction::recordSelectOptionsQuery' => function () use ($relationSearch): array {
                $received = [];
                $this->seed($kew = new Garden('Kew'), new Plant('Basil'));
                $relationSearch(AttachableRelationTable::class, $kew, 'plants', 'attach', static function (mixed $query, string $search) use (&$received): void {
                    $received = ['query' => $query, 'search' => $search];
                }, 'Ba');

                return $received;
            },
            'AssociateAction::recordSelect' => static function (): array {
                $received = [];
                AssociateAction::make()->recordSelect(static function (mixed $select) use (&$received): void {
                    $received = ['select' => $select];
                })->getRecordSelect();

                return $received;
            },
            'AssociateAction::recordSelectOptionsQuery' => function () use ($relationSearch): array {
                $received = [];
                $this->seed($kew = new Garden('Kew'), new Seedling('Nettle'));
                $relationSearch(AssociableRelationTable::class, $kew, 'seedlings', 'associate', static function (mixed $query, string $search) use (&$received): void {
                    $received = ['query' => $query, 'search' => $search];
                }, 'Ne');

                return $received;
            },
            // The create action answers `$action` too, so only the button's own action passes.
            'CreateAction::createAnotherAction' => static function (): array {
                $received = [];
                $create = CreateAction::make()->createAnotherAction(static function (mixed $action) use (&$received): void {
                    $received = ['action' => $action];
                });
                $create->getCreateAnotherAction();

                return array_filter($received, static fn(mixed $action): bool => $action !== $create);
            },
            // Only Create & create another keeps any of the form, so the driver clicks it.
            'CreateAction::preserveFormDataWhenCreatingAnother' => static function () use ($mountedOn): array {
                $received = [];
                $mountedOn(CreateAction::make()->recordClass(Product::class)->schema([TextInput::make('name')])->successNotification(null)->using(static fn(): Product => new Product('Fig'))->preserveFormDataWhenCreatingAnother(static function (mixed $data) use (&$received): array {
                    $received = ['data' => $data];

                    return [];
                }), ['name' => 'Fig'], ['another' => true]);

                return $received;
            },
            'ReplicateAction::beforeReplicaSaved' => function () use ($mountedOn): array {
                $received = [];
                $this->seed($product = new Product('Jam'));
                $mountedOn(ReplicateAction::make()->record($product)->schema([TextInput::make('name')])->successNotification(null)->beforeReplicaSaved(static function (mixed $replica) use (&$received): void {
                    $received = ['replica' => $replica];
                }), ['name' => 'Jam copy']);

                return $received;
            },
        ];
        $extras = new UtilityInjectionReader()->extras($this->docs);

        expect($extras)->not->toBe([]);

        foreach ($extras as $id => $extra) {
            expect(array_key_exists($id, $drivers))->toBeTrue("no driver runs the method of the extras \"{$id}\": add one here");
            [$short, $method] = explode('::', $id);

            expect($extra->class)->toEndWith('\\' . $short)
                ->and(method_exists($extra->class, $method))->toBeTrue("{$extra->class} has no method {$method}()");

            $received = $drivers[$id]();
            $listed = array_column(array_map(static fn(UtilityName $name): array => ['name' => $name->name, 'type' => $name->type], $extra->names), 'type', 'name');

            expect(array_keys($received))->toEqualCanonicalizing(array_keys($listed), "the closure of {$id} received different names than the extras list");

            foreach ($received as $name => $value) {
                expect(($this->type)($listed[$name], $value))->toBeTrue("\${$name} of {$id} is listed as {$listed[$name]}, but arrives as " . get_debug_type($value));
            }
        }
    });
});
