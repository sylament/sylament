<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Forms\Components\Select;
use Sylament\Forms\Components\TextInput;
use Sylament\Schemas\Components\Section;
use Sylament\Schemas\Schema;
use Sylament\Support\Evaluation\ClosureParameter;
use Sylament\Tables\Columns\Summarizers\Sum;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Filters\Filter;
use Sylament\Tables\Grouping\Group;
use Sylament\Tables\Table;
use Sylament\Tests\Fixtures\Actions\InjectedNamesForm;
use Sylament\Tests\Fixtures\Entity\LarderJar;
use Sylament\Tests\Fixtures\Entity\Product;
use Sylament\Tests\Fixtures\Schemas\UnnamedSchemaHost;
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
        $table = static fn(): Table => Table::make(new SummarizerMountHost())
            ->columns([TextColumn::make('label')->summarize(Sum::make())])
            ->filters([Filter::make('sealed')])
            ->groups([Group::make('label')]);
        $drivers = [
            'field' => fn(): Closure => $resolverOf(new UnnamedSchemaHost()->getSchema()->getComponents()[0]),
            'layout' => fn(): Closure => $resolverOf(Schema::make(new UnnamedSchemaHost())->components([Section::make('Details')])->getComponents()[0]),
            'schema' => fn(): Closure => $resolverOf(new UnnamedSchemaHost()->getSchema()),
            // No placement knows every name: a schema action has no table or selection, and a table action has no schema.
            // A name is answered by the first action that resolves it to a value.
            'action' => function () use ($resolverOf): Closure {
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

                $resolvers = array_map($resolverOf, [$inSchema, $onRow, $inBulk]);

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
            },
            'table' => fn(): Closure => $resolverOf($table()),
            'column' => fn(): Closure => $resolverOf($table()->getColumn('label')),
            'filter' => fn(): Closure => $resolverOf($table()->getFilter('sealed')),
            'group' => fn(): Closure => $resolverOf($table()->getGroup('label')),
            'summarizer' => fn(): Closure => $resolverOf($table()->getColumn('label')->getSummarizers()[0]->query($this->entityManager()->createQueryBuilder()->select('jar')->from(LarderJar::class, 'jar'))),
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
