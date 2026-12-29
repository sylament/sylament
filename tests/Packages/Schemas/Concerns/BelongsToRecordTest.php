<?php

declare(strict_types=1);

use Sylament\Forms\Components\Hidden;
use Sylament\Forms\Components\Repeater;
use Sylament\Forms\Components\TextInput;
use Sylament\Forms\Components\Toggle;
use Sylament\Schemas\Components\Component;
use Sylament\Schemas\Components\Group;
use Sylament\Schemas\Components\Section;
use Sylament\Schemas\Components\Tabs;
use Sylament\Schemas\Components\Tabs\Tab;
use Sylament\Schemas\Components\Text;
use Sylament\Schemas\Components\Wizard;
use Sylament\Schemas\Components\Wizard\Step;
use Sylament\Schemas\Concerns\HasSchemas;
use Sylament\Schemas\Contracts\InteractsWithSchemas;
use Sylament\Schemas\Exceptions\ValidationException;
use Sylament\Schemas\Schema;
use Sylament\Schemas\State\Casts\Contracts\StateCast;
use Sylament\Schemas\State\Casts\DateTimeStateCast;
use Sylament\Schemas\State\Casts\EnumStateCast;
use Sylament\Schemas\State\Get;
use Sylament\Schemas\State\Set;
use Sylament\Tests\Fixtures\Entity\Cabinet;
use Sylament\Tests\Fixtures\Entity\CabinetDivider;
use Sylament\Tests\Fixtures\Entity\CabinetDrawer;
use Sylament\Tests\Fixtures\Entity\CabinetLock;
use Sylament\Tests\Fixtures\Entity\Invoice;
use Sylament\Tests\Fixtures\Entity\InvoiceLine;
use Sylament\Tests\Fixtures\Entity\Lighthouse;
use Sylament\Tests\Fixtures\Entity\LighthouseLog;
use Sylament\Tests\Fixtures\Entity\Product;
use Sylament\Tests\Fixtures\Schemas\CabinetLayoutForm;
use Sylament\Tests\Fixtures\Schemas\CountingStateCast;
use Sylament\Tests\Fixtures\Schemas\DisplayOnlyComponent;
use Sylament\Tests\Fixtures\Schemas\PathComponent;
use Sylament\Tests\Fixtures\Schemas\Record\CardAuthor;
use Sylament\Tests\Fixtures\Schemas\Record\CardShade;
use Sylament\Tests\Fixtures\Schemas\Record\CatalogueCard;
use Sylament\Tests\Fixtures\Schemas\Record\SealedCard;
use Sylament\Tests\Fixtures\Schemas\Record\VettedCard;
use Sylament\Tests\Fixtures\Schemas\Selectors;
use Sylament\Tests\Fixtures\Schemas\SubtreeOwningGroup;
use Symfony\Component\PropertyAccess\Exception\NoSuchPropertyException;

beforeEach(function (): void {
    $this->host = $this->validatingRecordMappingHost();
});

describe('the binding', function (): void {
    it('declares a class without binding an instance, and builds one to map onto', function (): void {
        $schema = Schema::make()->record(CatalogueCard::class);

        expect($schema->getRecord())->toBeNull()
            ->and($schema->getRecordClass())->toBe(CatalogueCard::class)
            ->and($schema->getRecordInstance())->toBeInstanceOf(CatalogueCard::class);
    });

    it('binds raw record data without a class, and has no instance to map onto', function (): void {
        $schema = Schema::make()->record(['title' => 'Raw']);

        expect($schema->getRecord())->toBe(['title' => 'Raw'])
            ->and($schema->getRecordClass())->toBeNull()
            ->and($schema->getRecordInstance())->toBeNull();
    });

    it('runs a closure record once and stays bound to what it first returned', function (): void {
        $calls = 0;
        $schema = Schema::make()->record(function () use (&$calls): Product {
            $calls++;

            return new Product(name: "Read {$calls}");
        });

        expect($schema->getRecord()->name)->toBe('Read 1')
            ->and($schema->getRecordClass())->toBe(Product::class)
            ->and($schema->getRecord()->name)->toBe('Read 1')
            ->and($calls)->toBe(1);
    });

    it("stops claiming a binding of its own once a closure record has resolved to nothing", function (): void {
        $schema = Schema::make()->record(fn(): ?object => null);

        expect($schema->hasOwnRecord())->toBeTrue()
            ->and($schema->getRecord())->toBeNull()
            ->and($schema->hasOwnRecord())->toBeFalse();
    });

    it("answers a nested schema the record of the component it hangs off, unless asked to skip it", function (): void {
        $product = new Product(name: 'Section');
        $section = Section::make()->record($product);
        Schema::make()->record(new CatalogueCard())->components([$section])->getComponents();
        $nested = $section->getChildSchema();

        expect($nested->hasOwnRecord())->toBeFalse()
            ->and($nested->getRecord())->toBe($product)
            ->and($nested->getRecordClass())->toBe(Product::class)
            ->and($nested->getRecord(withParentComponentRecord: false))->toBeNull();
    });

    it('refuses by name a class whose constructor requires arguments', function (): void {
        expect(fn(): ?object => Schema::make()->record(Invoice::class)->getRecordInstance())->toThrow(
            LogicException::class,
            'Cannot map a new record onto the schema: ' . Invoice::class . ' requires constructor arguments, so the mapper cannot build it. Give the constructor defaults, or hand the schema a record built with its arguments, through record().',
        );
    });

    it('surfaces reflection for a class it cannot reach', function (string $class): void {
        expect(fn(): ?object => Schema::make()->record($class)->getRecordInstance())->toThrow(ReflectionException::class);
    })->with([
        'a private constructor' => SealedCard::class,
        'no such class' => 'Sylament\Tests\Fixtures\Schemas\Record\MissingCard',
    ]);
});

describe('fill() from an object', function (): void {
    it('reads only the paths its components declare, then fills them as an array would', function (): void {
        $card = new CatalogueCard();
        $card->title = 'dune';
        $card->shelfMark = 'Private';

        $schema = $this->host->mapping(
            TextInput::make('title')->afterStateHydrated(fn(TextInput $component, string $state): mixed => $component->state(ucfirst($state))),
            TextInput::make('titel'),
        );

        $schema->fill($card);

        expect($this->host->data)->toBe(['title' => 'Dune', 'titel' => null]);
    });

    it('sources state without binding the record it read', function (): void {
        $card = new CatalogueCard();
        $card->title = 'Dune';

        $schema = $this->host->mapping(TextInput::make('title'));

        $schema->fill($card);

        expect($this->host->data)->toBe(['title' => 'Dune'])
            ->and($schema->getRecord())->toBeNull()
            ->and(fn(): object => $schema->getData())->toThrow(LogicException::class, 'Schema::getData() needs a record it can map onto');
    });

    it('answers the same read as an array, leaving the bag alone', function (): void {
        $card = new CatalogueCard();
        $card->title = 'Dune';
        $card->shelfMark = 'Private';

        $schema = $this->host->mapping(TextInput::make('title'));

        expect($schema->getStateFromRecord($card))->toBe(['title' => 'Dune'])
            ->and($this->host->data)->toBe([]);
    });

    it('reads leniently, filling null where the record cannot supply a value the bag can hold', function (TextInput $field, array $expected): void {
        $card = new CatalogueCard();
        $card->author = new CardAuthor();
        $card->shade = CardShade::Slate;
        $this->host->mapping($field)->fill($card);

        expect($this->host->data)->toBe($expected);
    })->with([
        'a typed property never assigned' => fn(): array => [TextInput::make('unassigned'), ['unassigned' => null]],
        'an object no cast flattens' => fn(): array => [TextInput::make('author'), ['author' => null]],
        'an enum no cast flattens' => fn(): array => [TextInput::make('shade'), ['shade' => null]],
        'a leaf beneath a null intermediate' => fn(): array => [TextInput::make('binding.material'), ['binding' => ['material' => null]]],
    ]);

    it("reads an object the field's own casts flatten", function (TextInput $field, string $path, string $expected): void {
        $card = new CatalogueCard();
        $card->shade = CardShade::Slate;
        $card->catalogued = new DateTimeImmutable('2026-03-04 05:06:07');
        $this->host->mapping($field)->fill($card);

        expect($this->host->data[$path])->toBe($expected);
    })->with([
        'an enum' => fn(): array => [TextInput::make('shade')->stateCast(new EnumStateCast(CardShade::class)), 'shade', 'slate'],
        'a date' => fn(): array => [TextInput::make('catalogued')->stateCast(new DateTimeStateCast('Y-m-d', 'Y-m-d', 'UTC')), 'catalogued', '2026-03-04'],
    ]);
});

describe('getData()', function (): void {
    it('validates, writes every declared leaf onto the bound record and answers it', function (): void {
        $card = new CatalogueCard();
        $card->title = 'Dune';
        $card->shelfMark = 'Kept';

        $schema = $this->host->mapping(TextInput::make('title')->required())->record($card);
        $schema->fill($card);
        $this->host->data['title'] = 'Dune Messiah';

        expect($schema->getData())->toBe($card)
            ->and($card->title)->toBe('Dune Messiah')
            ->and($card->shelfMark)->toBe('Kept');
    });

    it('builds the record a class-string declares and writes onto it', function (): void {
        $schema = $this->host->mapping(TextInput::make('title'))->record(CatalogueCard::class);
        $this->host->data['title'] = 'Dune';

        expect($schema->getData())->toBeInstanceOf(CatalogueCard::class)
            ->title->toBe('Dune');
    });

    it('refuses a schema with no record it can map onto', function (?array $record): void {
        $schema = $this->host->mapping(TextInput::make('title'))->record($record);

        expect(fn(): object => $schema->getData())->toThrow(
            LogicException::class,
            'Schema::getData() needs a record it can map onto — record() with a bound instance or a class-string to construct; an array record only supplies state and cannot be mapped onto.',
        );
    })->with([
        'raw record data' => [['title' => 'Raw']],
        'no record at all' => [null],
    ]);

    it('throws a failing validation before it touches the record', function (): void {
        $card = new CatalogueCard();
        $card->author = new CardAuthor();
        $card->author->name = 'Ada';

        $schema = $this->host->mapping(
            TextInput::make('title')->required(),
            Section::make()->statePath('author')->components([TextInput::make('name')]),
        )->record($card);
        $schema->fill($card);
        $this->host->data['author']['name'] = 'Grace';

        expect(fn(): object => $schema->getData())->toThrow(ValidationException::class)
            ->and($this->host->getErrorsForSchemaStatePath('data.title'))->toBe(['This value should not be blank.'])
            ->and($card->author->name)->toBe('Ada');
    });

    it("validates the mapped record after writing it, filing each violation under the field that maps it", function (): void {
        $card = new VettedCard();
        $schema = $this->host->mapping(
            TextInput::make('title'),
            Section::make()->statePath('author')->components([TextInput::make('name')]),
        )->record($card);
        $schema->fill($card);
        $this->host->data['title'] = VettedCard::WITHDRAWN;
        $this->host->data['author']['name'] = 'Al';

        expect(fn(): object => $schema->getData())->toThrow(ValidationException::class)
            ->and($this->host->getErrorsForSchemaStatePath('data.title'))->toBe(['That title is withdrawn.'])
            ->and($this->host->getErrorsForSchemaStatePath('data.author.name'))->toBe(['The author name is too short.'])
            ->and($card->title)->toBe(VettedCard::WITHDRAWN);
    });

    it("maps a state handed in without validating it, and still validates the record", function (): void {
        $card = new VettedCard();
        $schema = $this->host->mapping(
            TextInput::make('title')->required(),
            Section::make()->statePath('author')->components([TextInput::make('name')]),
        )->record($card);

        expect(fn(): object => $schema->getData(['title' => '', 'author' => ['name' => 'Al']]))->toThrow(ValidationException::class)
            ->and($card->title)->toBe('')
            ->and($this->host->getErrorsForSchemaStatePath('data.title'))->toBe([])
            ->and($this->host->getErrorsForSchemaStatePath('data.author.name'))->toBe(['The author name is too short.']);
    });

    it('writes strictly, refusing a path the record cannot take by name', function (string $path, array $state, string $exception, string $message): void {
        $schema = $this->host->mapping(TextInput::make($path))->record(new CatalogueCard());
        $this->host->data = $state;

        expect(fn(): object => $schema->getData())->toThrow($exception, $message);
    })->with([
        'a misspelled property' => ['titel', ['titel' => 'Dune'], NoSuchPropertyException::class, 'titel'],
        'a null intermediate no class can fill' => ['label.text', ['label' => ['text' => 'Spine']], LogicException::class, 'Cannot map state path "label.text" onto ' . CatalogueCard::class . ': "label" declares no object the mapper can construct'],
        'a null intermediate whose class needs arguments' => ['binding.material', ['binding' => ['material' => 'Cloth']], LogicException::class, 'requires constructor arguments'],
        'an object collection' => ['contributors.0.name', ['contributors' => [['name' => 'Ada']]], LogicException::class, 'contributors'],
    ]);
});

describe('the record path map', function (): void {
    it('round-trips a nested object in place', function (): void {
        $card = new CatalogueCard();
        $card->author = new CardAuthor();

        $author = $card->author;

        $author->name = 'Ada';

        $schema = $this->host->mapping(Section::make()->statePath('author')->components([TextInput::make('name')]))->record($card);

        $schema->fill($card);

        $filled = $this->host->data;
        $this->host->data['author']['name'] = 'Grace';
        $schema->getData();

        expect($filled)->toBe(['author' => ['name' => 'Ada']])
            ->and($card->author)->toBe($author)
            ->and($author->name)->toBe('Grace');
    });

    it('reads an array branch leaf by leaf and writes it back keeping the keys it does not map', function (): void {
        $card = new CatalogueCard();
        $card->meta = ['note' => 'First', 'unmanaged' => 'Kept'];

        $schema = $this->host->mapping(Section::make()->statePath('meta')->components([TextInput::make('note')]))->record($card);

        $schema->fill($card);

        $filled = $this->host->data;
        $this->host->data['meta']['note'] = 'Second';
        $schema->getData();

        expect($filled)->toBe(['meta' => ['note' => 'First']])
            ->and($card->meta)->toBe(['note' => 'Second', 'unmanaged' => 'Kept']);
    });

    it('builds a missing nested object from its declared type', function (): void {
        $schema = $this->host->mapping(Section::make()->statePath('author')->components([TextInput::make('name')]))->record(CatalogueCard::class);
        $this->host->data = ['author' => ['name' => 'Ada']];

        expect($schema->getData()->author)->toBeInstanceOf(CardAuthor::class)
            ->name->toBe('Ada');
    });

    it('keeps a field a leaf when a path-less decoration hangs off it', function (): void {
        $card = new CatalogueCard();
        $card->title = 'Dune';
        $this->host->mapping(TextInput::make('title')->helperText('As printed on the spine'))->fill($card);

        expect($this->host->data)->toBe(['title' => 'Dune']);
    });

    it('lets two fields that own no subtree share one path, both writing it', function (): void {
        $card = new CatalogueCard();
        $schema = $this->host->mapping(TextInput::make('title'), TextInput::make('title'))->record($card);
        $this->host->data['title'] = 'Dune';

        expect($schema->getData()->title)->toBe('Dune');
    });
});

describe('a component owning its record subtree', function (): void {
    it('reads its property whole and writes the state of the fields inside it back as its value, speaking for them', function (): void {
        $card = new CatalogueCard();
        $card->meta = ['note' => 'First', 'undeclared' => 'Kept'];

        $schema = $this->host->mapping(SubtreeOwningGroup::make([TextInput::make('note')])->statePath('meta'))->record($card);

        $schema->fill($card);

        $filled = $this->host->data;
        $this->host->data['meta']['note'] = 'Second';
        $schema->getData();

        expect($filled)->toBe(['meta' => ['note' => 'First', 'undeclared' => 'Kept']])
            ->and($card->meta)->toBe(['note' => 'Second']);
    });

    it('refuses a component outside its tree whose path nests under its own', function (): void {
        $schema = $this->host->mapping(
            SubtreeOwningGroup::make([TextInput::make('note')])->statePath('meta'),
            TextInput::make('meta.extra'),
        )->record(new CatalogueCard());

        expect(fn(): Schema => $schema->fill(new CatalogueCard()))->toThrow(
            LogicException::class,
            TextInput::class . ' declares state path "meta.extra", which nests under "meta" — a path ' . SubtreeOwningGroup::class . ' maps wholesale, so this component would neither fill nor save. Move it inside that component\'s schema, or move its state path out from under "meta".',
        );
    });

    it('refuses a second component claiming its path', function (): void {
        $schema = $this->host->mapping(
            SubtreeOwningGroup::make([TextInput::make('note')])->statePath('meta'),
            TextInput::make('meta'),
        )->record(new CatalogueCard());

        expect(fn(): Schema => $schema->fill(new CatalogueCard()))->toThrow(
            LogicException::class,
            SubtreeOwningGroup::class . ' and ' . TextInput::class . ' both map record path "meta", which one of them maps wholesale',
        );
    });
});

describe('the nullable branch pass', function (): void {
    it('nulls a blank branch whole, writing none of its leaves', function (): void {
        $card = new CatalogueCard();
        $card->author = new CardAuthor();
        $card->author->name = 'Ada';

        $schema = $this->host->mapping(Section::make()->statePath('author')->nullWhenBlank()->components([TextInput::make('name')]))->record($card);
        $schema->fill($card);
        $this->host->data['author']['name'] = null;

        expect($schema->getData()->author)->toBeNull();
    });

    it('nulls the outer of two blank branches first, so the inner one is never asked', function (): void {
        $card = new CatalogueCard();
        $card->author = new CardAuthor();

        $schema = $this->host->mapping(
            Section::make()->statePath('author.address')->nullWhenBlank()->components([TextInput::make('city')]),
            Section::make()->statePath('author')->nullWhenBlank()->components([TextInput::make('name')]),
        )->record($card);
        $this->host->data = ['author' => ['name' => null, 'address' => ['city' => null]]];

        expect($schema->getData()->author)->toBeNull();
    });

    it('leaves a branch alone that the submission no longer carries', function (): void {
        $card = new CatalogueCard();
        $card->author = new CardAuthor();

        $author = $card->author;

        $schema = $this->host->mapping(
            TextInput::make('title'),
            Section::make()->statePath('author')->nullWhenBlank()->hidden()->components([TextInput::make('name')]),
        )->record($card);
        $this->host->data = ['title' => 'Dune', 'author' => ['name' => null]];

        expect($schema->getData())->title->toBe('Dune')
            ->author->toBe($author);
    });
});

describe('the relationship hooks', function (): void {
    it("fills a hooked path from its load hook, where the record's own read would skip the object", function (): void {
        $card = new CatalogueCard();
        $card->author = new CardAuthor();
        $card->author->name = 'Ada';
        $this->host->mapping(TextInput::make('author')->loadStateFromRelationshipsUsing(fn(CatalogueCard $record): ?string => $record->author?->name))->fill($card);

        expect($this->host->data)->toBe(['author' => 'Ada']);
    });

    it('hands a hooked path to its save hook, which owns the write, even on a record never saved', function (): void {
        $card = new CatalogueCard();
        $card->author = new CardAuthor();

        $author = $card->author;

        $received = [];
        $schema = $this->host->mapping(TextInput::make('author')->saveRelationshipsUsing(function (CatalogueCard $record, mixed $state) use (&$received): void {
            $received[] = [$record, $state];
        }))->record($card);
        $this->host->data['author'] = 'Grace';

        $schema->getData();

        expect($received)->toBe([[$card, 'Grace']])
            ->and($card->author)->toBe($author);
    });

    it('lets a hook own an object collection the record would refuse', function (): void {
        $card = new CatalogueCard();
        $schema = $this->host->mapping(TextInput::make('contributors')->saveRelationshipsUsing(function (CatalogueCard $record, array $state): void {
            foreach ($state as $name) {
                $contributor = new CardAuthor();
                $contributor->name = $name;
                $record->contributors->add($contributor);
            }
        }))->record($card);
        $this->host->data['contributors'] = ['Ada'];

        expect($schema->getData()->contributors->first()->name)->toBe('Ada');
    });

    it('runs no save hook when the validation fails', function (): void {
        $calls = 0;
        $schema = $this->host->mapping(
            TextInput::make('title')->required(),
            TextInput::make('author')->saveRelationshipsUsing(function () use (&$calls): void {
                $calls++;
            }),
        )->record(new CatalogueCard());
        $this->host->data = ['title' => '', 'author' => 'Ada'];

        expect(fn(): object => $schema->getData())->toThrow(ValidationException::class)
            ->and($calls)->toBe(0);
    });

    it('fires a hook only where the dehydrated state carries its path', function (): void {
        $fired = [];
        $hook = function (TextInput $component) use (&$fired): void {
            $fired[] = $component->getName();
        };
        $schema = $this->host->mapping(
            TextInput::make('title')->saveRelationshipsUsing($hook),
            TextInput::make('shelfMark')->hidden()->saveRelationshipsUsing($hook),
            TextInput::make('author')->hidden()->dehydratedWhenHidden()->saveRelationshipsUsing($hook),
        )->record(new CatalogueCard());
        $this->host->data = ['title' => 'Dune', 'shelfMark' => 'A1', 'author' => 'Ada'];

        $schema->getData();

        expect($fired)->toBe(['title', 'author']);
    });

    it('files a record violation raised beneath a subtree owner under the field inside it', function (): void {
        $card = new VettedCard();
        $schema = $this->host->mapping(
            SubtreeOwningGroup::make([TextInput::make('name')])->statePath('author')->saveRelationshipsUsing(function (VettedCard $record, array $state): void {
                $record->author->name = $state['name'];
            }),
        )->record($card);
        $this->host->data['author']['name'] = 'Al';

        expect(fn(): object => $schema->getData())->toThrow(ValidationException::class)
            ->and($this->host->getErrorsForSchemaStatePath('data.author.name'))->toBe(['The author name is too short.']);
    });

    it('refuses a hook the record path map does not carry, on fill as on save', function (Component $component, string $reason): void {
        $schema = $this->host->mapping($component)->record(new CatalogueCard());

        expect(fn(): Schema => $schema->fill(new CatalogueCard()))->toThrow(LogicException::class, $reason)
            ->and(fn(): object => $schema->getData())->toThrow(LogicException::class, $reason);
    })->with([
        'a component without a state path' => fn(): array => [
            Section::make()->saveRelationshipsUsing(fn(): null => null),
            Section::class . ' declares a relationship hook, but the record path map does not carry it, so the hook could never fire — it names no record path. Give it the statePath() of the association it maps, or drop the hook.',
        ],
        'a container whose fields carry the paths' => fn(): array => [
            Section::make()->statePath('author')->components([TextInput::make('name')])->loadStateFromRelationshipsUsing(fn(): array => []),
            Section::class . ' declares a relationship hook, but the record path map does not carry it, so the hook could never fire — the map takes the paths of the components nested inside it instead of its own. Declare ownsRecordSubtree() so it maps whole, or drop the hook.',
        ],
        'a field beneath an owner that does not route it' => fn(): array => [
            SubtreeOwningGroup::make([TextInput::make('name')->saveRelationshipsUsing(fn(): null => null)])->statePath('meta'),
            TextInput::class . ' declares a relationship hook, but the record path map does not carry it, so the hook could never fire — a component above it owns its record subtree without routing the hooks beneath it. Declare relationship() on that component, move this one out from under it, or drop the hook.',
        ],
    ]);

    it('fills a schema bound only to a record class from defaults, and refuses the misplaced hook on getData()', function (): void {
        $schema = $this->host->mapping(Section::make()->saveRelationshipsUsing(fn(): null => null))->record(CatalogueCard::class);

        expect($schema->fill())->toBe($schema)
            ->and(fn(): object => $schema->getData())->toThrow(LogicException::class, 'declares a relationship hook, but the record path map does not carry it');
    });

    it('leaves a hook to the nearest owner that routes its path', function (): void {
        $card = new CatalogueCard();
        $card->meta = ['note' => 'First'];

        $schema = $this->host->mapping(
            SubtreeOwningGroup::make([TextInput::make('note')->saveRelationshipsUsing(fn(): null => null)])->statePath('meta')->routeHooksAt('note'),
        )->record($card);

        $schema->fill($card);
        $this->host->data['meta']['note'] = 'Second';

        expect($schema->getData()->meta)->toBe(['note' => 'Second']);
    });

    it('keeps refusing a hook beneath a routing owner that the owner does not take', function (SubtreeOwningGroup $owner): void {
        $schema = $this->host->mapping($owner)->record(new CatalogueCard());

        expect(fn(): Schema => $schema->fill(new CatalogueCard()))->toThrow(LogicException::class, 'declares a relationship hook, but the record path map does not carry it');
    })->with([
        'a path it does not route' => fn(): SubtreeOwningGroup => SubtreeOwningGroup::make([
            TextInput::make('note')->saveRelationshipsUsing(fn(): null => null),
        ])->statePath('meta')->routeHooksAt('summary'),
        'beneath an inner owner that does not route it' => fn(): SubtreeOwningGroup => SubtreeOwningGroup::make([
            SubtreeOwningGroup::make([TextInput::make('note')->saveRelationshipsUsing(fn(): null => null)])->statePath('inner'),
        ])->statePath('meta')->routeHooksAt('inner.note'),
        'the earlier of two hooked fields sharing its path' => fn(): SubtreeOwningGroup => SubtreeOwningGroup::make([
            TextInput::make('note')->saveRelationshipsUsing(fn(): null => null),
            TextInput::make('note')->saveRelationshipsUsing(fn(): null => null),
        ])->statePath('meta')->routeHooksAt('note'),
        'a component without a state path' => fn(): SubtreeOwningGroup => SubtreeOwningGroup::make([
            TextInput::make('note'),
            Section::make()->saveRelationshipsUsing(fn(): null => null),
        ])->statePath('meta')->routeHooksAt('note'),
        'a container whose fields carry the paths' => fn(): SubtreeOwningGroup => SubtreeOwningGroup::make([
            Section::make()->statePath('detail')->components([TextInput::make('note')])->saveRelationshipsUsing(fn(): null => null),
        ])->statePath('meta')->routeHooksAt('detail'),
    ]);

    it('names every hook beneath it that no nested owner speaks for, relative to the schema asked', function (): void {
        $title = TextInput::make('title')->saveRelationshipsUsing(fn(): null => null);
        $note = TextInput::make('note')->loadStateFromRelationshipsUsing(fn(): null => null);
        $name = TextInput::make('name')->saveRelationshipsUsing(fn(): null => null);
        $owner = SubtreeOwningGroup::make([$name])->statePath('author')->saveRelationshipsUsing(fn(): null => null);
        $schema = $this->host->mapping($title, Section::make()->statePath('meta')->components([$note]), $owner, TextInput::make('shelfMark'));

        expect($schema->getNestedRelationshipHooks())->toBe(['title' => $title, 'meta.note' => $note, 'author' => $owner])
            ->and($owner->getChildSchema()->getNestedRelationshipHooks())->toBe(['name' => $name]);
    });
});

describe('findUnmappedAdditions()', function (): void {
    it('answers the leaf paths a hook added that no component maps', function (array $before, array $after, array $expected): void {
        $schema = $this->host->mapping(
            TextInput::make('title'),
            TextInput::make('shelfMark')->hidden(),
            TextInput::make('catalogued')->dehydrated(false),
            Section::make()->statePath('author')->components([TextInput::make('name')]),
            SubtreeOwningGroup::make([TextInput::make('note')])->statePath('meta'),
        );

        expect($schema->findUnmappedAdditions($before, $after))->toBe($expected);
    })->with([
        'a key nothing maps' => [['title' => 'Dune'], ['title' => 'Dune', 'stamp' => 'x', 'flags' => ['a' => 1]], ['stamp', 'flags.a']],
        'a key the state already held' => [['title' => 'Dune', 'typed' => 'client'], ['title' => 'Dune', 'typed' => 'hook'], []],
        'an overwrite of a mapped key' => [['title' => 'Dune'], ['title' => 'Messiah'], []],
        "a hidden or dehydrated(false) field's key" => [[], ['shelfMark' => 'A1', 'catalogued' => '2026-03-04'], []],
        "a key inside an owner's value" => [['meta' => ['note' => 'a']], ['meta' => ['note' => 'a', 'extra' => 'b']], []],
        'a dotted key, read as one key rather than as the path the state already holds' => [['flags' => ['a' => 1]], ['flags' => ['a' => 1], 'flags.a' => 1], ['flags.a']],
        'a removed key' => [['title' => 'Dune', 'author' => ['name' => 'Ada']], ['title' => 'Dune'], []],
        'a mapped branch emptied' => [['author' => ['name' => 'Ada']], ['author' => []], []],
    ]);

    it('answers a mapped branch a hook replaced with null', function (): void {
        $schema = $this->host->mapping(Section::make()->statePath('author')->components([TextInput::make('name')]));

        expect($schema->findUnmappedAdditions(['author' => ['name' => 'Ada']], ['author' => null]))->toBe(['author']);
    });

    it("writes a hidden field's key a hook put back, since the map carries it", function (): void {
        $schema = $this->host->mapping(TextInput::make('title'), TextInput::make('shelfMark')->hidden())->record(new CatalogueCard());
        $this->host->data['title'] = 'Dune';
        $state = $schema->getState();

        expect($state)->toBe(['title' => 'Dune'])
            ->and($schema->getData([...$state, 'shelfMark' => 'A1'])->shelfMark)->toBe('A1');
    });
});

describe('loadStateFromRelationships()', function (): void {
    it('reads every hooked path back off the record without a statement, and leaves the rest alone', function (): void {
        $this->seed(new InvoiceLine(new Invoice(7), line: 1, note: 'Stored'));
        $line = $this->entityManager()->find(InvoiceLine::class, ['invoice' => 7, 'line' => 1]);
        $hydrated = 0;
        $schema = $this->host->mapping(
            TextInput::make('invoice')
                ->default(99)
                ->loadStateFromRelationshipsUsing(fn(InvoiceLine $record): int => $record->invoice->id)
                ->afterStateHydrated(function () use (&$hydrated): void {
                    $hydrated++;
                }),
            TextInput::make('note'),
        )->record($line);
        $schema->fill($line);
        $this->host->data['note'] = 'Typed';
        $line->invoice = new Invoice(8);
        $statements = count($this->statementsRun());

        $schema->loadStateFromRelationships();

        expect($this->host->data)->toBe(['invoice' => 8, 'note' => 'Typed'])
            ->and($hydrated)->toBe(2)
            ->and($this->statementsRun())->toHaveCount($statements);
    });

    it('hands a relationship back as the flushed record gives it, so a field the save never wrote reads what the record holds', function (): void {
        $this->seed(new InvoiceLine(new Invoice(7), line: 1, note: 'Stored'));
        $line = $this->entityManager()->find(InvoiceLine::class, ['invoice' => 7, 'line' => 1]);
        $schema = $this->host->mapping(
            TextInput::make('note'),
            Group::make([TextInput::make('id'), TextInput::make('nickname')->dehydrated(false)])->relationship('invoice'),
        )->record($line);
        $schema->fill($line);
        $this->host->data['note'] = 'Edited';
        $this->host->data['invoice']['nickname'] = 'Typed';
        $schema->getData();
        $this->entityManager()->flush();

        $schema->loadStateFromRelationships();

        expect($this->host->data)->toBe(['note' => 'Edited', 'invoice' => ['id' => 7, 'nickname' => null]])
            ->and($this->reload($line)->note)->toBe('Edited');
    });

    it('reads nothing for a schema bound to no record', function (?string $record): void {
        $calls = 0;
        $schema = $this->host->mapping(TextInput::make('title')->loadStateFromRelationshipsUsing(function () use (&$calls): string {
            $calls++;

            return 'Read';
        }))->record($record);
        $this->host->data['title'] = 'Typed';

        $schema->loadStateFromRelationships();

        expect($this->host->data)->toBe(['title' => 'Typed'])
            ->and($calls)->toBe(0);
    })->with([
        'unbound' => [null],
        'a class-string binding' => [CatalogueCard::class],
    ]);
});

describe('a component that only displays', function (): void {
    it('leaves the value it shows out of the bag a record fills', function (): void {
        $card = new CatalogueCard();
        $card->title = 'Dune';
        $card->shelfMark = 'Private';

        $this->host->mapping(TextInput::make('title'), DisplayOnlyComponent::make('shelfMark'))->fill($card);

        expect($this->host->data)->toBe(['title' => 'Dune']);
    });

    it('leaves a field of its path to fill through its own cast and to save, whichever is declared first', function (Closure $components): void {
        $card = new CatalogueCard();
        $card->shade = CardShade::Slate;
        $schema = $this->host->mapping(...$components())->record($card);
        $schema->fill($card);

        expect($this->host->data)->toBe(['shade' => 'slate']);

        $this->host->data['shade'] = 'ivory';

        expect($schema->getData()->shade)->toBe(CardShade::Ivory);
    })->with([
        'the display first' => [fn(): array => [DisplayOnlyComponent::make('shade'), TextInput::make('shade')->stateCast(new EnumStateCast(CardShade::class))]],
        'the field first' => [fn(): array => [TextInput::make('shade')->stateCast(new EnumStateCast(CardShade::class)), DisplayOnlyComponent::make('shade')]],
    ]);

    it('sits beside a component that owns its record subtree, at its path or beneath it', function (string $path): void {
        $lighthouse = new Lighthouse();
        $lighthouse->setLog(new LighthouseLog());
        $schema = $this->host->mapping(DisplayOnlyComponent::make($path), Group::make([TextInput::make('keeper')])->relationship('log'))->record($lighthouse);
        $schema->fill($lighthouse);

        expect($this->host->data)->toBe(['log' => ['keeper' => '']]);

        $this->host->data['log']['keeper'] = 'Ada';

        expect($schema->getData()->getLog()->keeper)->toBe('Ada');
    })->with([
        'at its path' => ['log'],
        'beneath it' => ['log.openedOn'],
    ]);

    it('nulls no branch from a layout of its own kind, though a field beneath the same path is blank', function (): void {
        $card = new CatalogueCard();
        $card->author = new CardAuthor();
        $card->author->email = 'ada@example.com';
        $schema = $this->host->mapping(
            Group::make([DisplayOnlyComponent::make('email')])->statePath('author')->nullWhenBlank(),
            TextInput::make('author.name'),
        )->record($card);
        $schema->fill($card);

        expect($schema->getData()->author)->toBe($card->author)
            ->email->toBe('ada@example.com');
    });

    it('is refused as an addition no component maps when a hook adds its path', function (): void {
        $schema = $this->host->mapping(TextInput::make('title'), DisplayOnlyComponent::make('shelfMark'))->record(new CatalogueCard());

        expect($schema->findUnmappedAdditions(['title' => 'Dune'], ['title' => 'Dune', 'shelfMark' => 'Added']))->toBe(['shelfMark']);
    });
});

describe('what a save writes for a field the state has nothing for', function (): void {
    beforeEach(function (): void {
        $this->cabinet = new Cabinet(['kind' => 'steel', 'code' => '4711', 'sealed' => true]);
        $this->cabinet->addDrawer(new CabinetDrawer('Top', ['code' => '12', 'note' => 'Oak']));
        $this->cabinet->lock = new CabinetLock('disc', ['code' => '42']);
        $this->seed($this->cabinet);
        $this->stored = fn(): array => [
            ...($cabinet = $this->reload($this->cabinet))->details,
            'lock' => $cabinet->lock instanceof CabinetLock ? [$cabinet->lock->kind, $cabinet->lock->details['code']] : null,
            'drawers' => $cabinet->drawers->map(static fn(CabinetDrawer $drawer): array => $drawer->details)->toArray(),
        ];
        $this->untouched = ['kind' => 'steel', 'code' => '4711', 'sealed' => true, 'lock' => ['disc', '42'], 'drawers' => [['code' => '12', 'note' => 'Oak']]];
    });

    it('is null where the server cleared it, whether a closure chooses fields or not', function (Closure $fields, Closure $clear, array $written, array $others): void {
        CabinetLayoutForm::layOut(static fn(CabinetLayoutForm $form): array => [
            Toggle::make('clear')->dehydrated(false)->afterStateUpdated(static fn(Set $set): mixed => $clear($set, $form)),
            ...$fields(),
            ...$others,
        ]);
        $this->createLiveComponent(CabinetLayoutForm::class, ['cabinetId' => $this->cabinet->id])->refresh()->set('data.clear', true)->call('save');

        expect(($this->stored)())->toEqual([...$this->untouched, ...$written]);
    })->with([
        '$set() of the array around them' => [
            static fn(): array => [TextInput::make('details.kind'), TextInput::make('details.code')],
            static fn(Set $set): mixed => $set('details', []),
            ['kind' => null, 'code' => null],
        ],
        '$set() of their group' => [
            static fn(): array => [Group::make([TextInput::make('kind'), TextInput::make('code')])->statePath('details')],
            static fn(Set $set): mixed => $set('details', null),
            ['kind' => null, 'code' => null],
        ],
        '$set() of their relationship' => [
            static fn(): array => [Section::make()->relationship('lock')->components([TextInput::make('kind'), TextInput::make('details.code')])],
            static fn(Set $set): mixed => $set('lock', []),
            ['lock' => [null, null]],
        ],
        '$set() of the array around them, which a layout of a text names' => [
            static fn(): array => [Group::make([Text::make('Its details')])->statePath('details'), TextInput::make('details.code')],
            static fn(Set $set): mixed => $set('details', []),
            ['code' => null],
        ],
        'a state it assigns' => [
            static fn(): array => [TextInput::make('details.kind'), TextInput::make('details.code')],
            static fn(Set $set, CabinetLayoutForm $form): array => $form->data = ['details' => ['kind' => 'wood']],
            ['kind' => 'wood', 'code' => null],
        ],
        'a fill without it' => [
            static fn(): array => [TextInput::make('details.kind'), TextInput::make('details.code')],
            static fn(Set $set, CabinetLayoutForm $form): Schema => $form->getSchema('form')->fill(['details' => ['kind' => 'wood']]),
            ['kind' => 'wood', 'code' => null],
        ],
    ])->with([
        'none does' => [[]],
        'one does' => [[Section::make()->components(static fn(): array => [Text::make('Chosen')])]],
    ]);

    it('is null where a closure chose it after the fill, and what somebody types into it', function (Closure $layout, array $written, string $path, array $typed): void {
        CabinetLayoutForm::layOut(static fn(): array => [Toggle::make('edit')->dehydrated(false), $layout(static fn(Get $get, array $chosen, array $others = []): array => $get('/data.edit') ? $chosen : $others)]);
        $tester = $this->createLiveComponent(CabinetLayoutForm::class, ['cabinetId' => $this->cabinet->id])->refresh()->set('data.edit', true);

        expect($tester->render()->crawler()->filter('input' . Selectors::boundTo($path))->attr('value'))->toBeEmpty();

        $tester->call('save');

        expect(($this->stored)())->toEqual([...$this->untouched, ...$written]);

        $tester->set($path, 'Typed')->call('save');

        expect(($this->stored)())->toEqual([...$this->untouched, ...$written, ...$typed]);
    })->with([
        'in a layout without a path' => [
            static fn(Closure $choose): Section => Section::make()->components(static fn(Get $get): array => $choose($get, [TextInput::make('details.code'), Toggle::make('details.sealed')])),
            ['code' => null, 'sealed' => false],
            'data.details.code',
            ['code' => 'Typed'],
        ],
        'in a layout with one, in place of another field' => [
            static fn(Closure $choose): Group => Group::make(static fn(Get $get): array => $choose($get, [TextInput::make('code')], [TextInput::make('kind')]))->statePath('details'),
            ['code' => null],
            'data.details.code',
            ['code' => 'Typed'],
        ],
        'in a layout with one, in place of a display' => [
            static fn(Closure $choose): Group => Group::make(static fn(Get $get): array => $choose($get, [TextInput::make('code')], [DisplayOnlyComponent::make('code')]))->statePath('details'),
            ['code' => null],
            'data.details.code',
            ['code' => 'Typed'],
        ],
        'in a relationship' => [
            static fn(Closure $choose): Section => Section::make()->relationship('lock')->components(static fn(Get $get): array => $choose($get, [TextInput::make('kind'), TextInput::make('details.code')])),
            ['lock' => [null, null]],
            'data.lock.kind',
            ['lock' => ['Typed', null]],
        ],
        'in the items of a collection' => [
            static fn(Closure $choose): Repeater => Repeater::make('drawers')->relationship()->components([Section::make()->components(static fn(Get $get): array => $choose($get, [TextInput::make('details.code')]))]),
            ['drawers' => [['code' => null, 'note' => 'Oak']]],
            'data.drawers.record-1.details.code',
            ['drawers' => [['code' => 'Typed', 'note' => 'Oak']]],
        ],
    ]);

    it('removes the stored items of a repeater a closure chose after the fill, and the record of a relationship whose condition finds nothing', function (Closure $chosen, array $written): void {
        CabinetLayoutForm::layOut(static fn(): array => [
            Toggle::make('edit')->dehydrated(false),
            Section::make()->components(static fn(Get $get): array => $get('edit') ? [$chosen()] : []),
        ]);
        $this->createLiveComponent(CabinetLayoutForm::class, ['cabinetId' => $this->cabinet->id])->refresh()->set('data.edit', true)->call('save');

        expect(($this->stored)())->toEqual([...$this->untouched, ...$written]);
    })->with([
        'a repeater' => [static fn(): Repeater => Repeater::make('drawers')->relationship()->components([TextInput::make('label')]), ['drawers' => []]],
        'a relationship' => [static fn(): Section => Section::make()->relationship('lock', condition: static fn(?array $state): bool => ($state['kind'] ?? null) !== null)->components([TextInput::make('kind')]), ['lock' => null]],
    ]);

    it('is what the record holds where its layout had neither a field nor a display, and nothing while it has none', function (Closure $layout, string $path, string $value, array $typed, Closure $otherwise): void {
        CabinetLayoutForm::layOut(static fn(): array => [Toggle::make('edit')->dehydrated(false), $layout(static fn(Get $get): array => $get('/data.edit') ? [TextInput::make('code')] : $otherwise())]);
        $tester = $this->createLiveComponent(CabinetLayoutForm::class, ['cabinetId' => $this->cabinet->id])->refresh()->call('save');

        expect(($this->stored)())->toEqual($this->untouched);

        $tester->set('data.edit', true);

        expect($tester->render()->crawler()->filter('input' . Selectors::boundTo($path))->attr('value'))->toBe($value);

        $tester->call('save');

        expect(($this->stored)())->toEqual($this->untouched);

        $tester->set($path, 'Typed')->call('save');

        expect(($this->stored)())->toEqual([...$this->untouched, ...$typed]);
    })->with([
        'itself' => [static fn(Closure $children): Group => Group::make($children)->statePath('details'), 'data.details.code', '4711', ['code' => 'Typed']],
        'around another layout' => [static fn(Closure $children): Group => Group::make([Text::make('Its code'), Section::make()->components($children)])->statePath('details'), 'data.details.code', '4711', ['code' => 'Typed']],
        'that a closure chose' => [static fn(Closure $children): Section => Section::make()->components(static fn(): array => [Group::make($children)->statePath('details')]), 'data.details.code', '4711', ['code' => 'Typed']],
        'in its slot' => [static fn(Closure $children): Section => Section::make('Order')->statePath('details')->footer($children), 'data.details.code', '4711', ['code' => 'Typed']],
        'in a relationship' => [static fn(Closure $children): Section => Section::make()->relationship('lock')->components([Group::make($children)->statePath('details')]), 'data.lock.details.code', '42', ['lock' => ['disc', 'Typed']]],
        'in an item' => [static fn(Closure $children): Repeater => Repeater::make('drawers')->relationship()->components([Group::make($children)->statePath('details')]), 'data.drawers.record-1.details.code', '12', ['drawers' => [['code' => 'Typed', 'note' => 'Oak']]]],
    ])->with([
        'nothing' => [static fn(): array => []],
        'a text' => [static fn(): array => [Text::make('No code')]],
    ]);

    it('is what the record holds since the last save, where the layout is in a relationship', function (): void {
        CabinetLayoutForm::layOut(static fn(): array => [
            Toggle::make('edit')->dehydrated(false),
            Section::make()->relationship('lock')->components([Group::make(static fn(Get $get): array => $get('/data.edit') ? [TextInput::make('code')] : [])->statePath('details')]),
        ]);
        $tester = $this->createLiveComponent(CabinetLayoutForm::class, ['cabinetId' => $this->cabinet->id])->refresh();
        $this->reload($this->cabinet)->lock->details = ['code' => '43'];
        $this->entityManager()->flush();
        $tester->call('save')->set('data.edit', true)->call('save');

        expect(($this->stored)()['lock'])->toBe(['disc', '43']);
    });

    it('is null once the server has cleared the value its layout was read for', function (Closure $clear): void {
        CabinetLayoutForm::layOut(static fn(CabinetLayoutForm $form): array => [
            Toggle::make('clear')->dehydrated(false)->afterStateUpdated(static fn(Set $set): mixed => $clear($set, $form)),
            Toggle::make('edit')->dehydrated(false),
            Group::make(static fn(Get $get): array => $get('/data.edit') ? [TextInput::make('code')] : [])->statePath('details'),
        ]);
        $this->createLiveComponent(CabinetLayoutForm::class, ['cabinetId' => $this->cabinet->id])->refresh()->set('data.clear', true)->set('data.edit', true)->call('save');

        expect(($this->stored)())->toEqual([...$this->untouched, 'code' => null]);
    })->with([
        'by $set()' => [static fn(Set $set): mixed => $set('details', [])],
        'by a defaults fill' => [static fn(Set $set, CabinetLayoutForm $form): Schema => $form->getSchema('form')->fill()],
    ]);

    it('counts as no update of the layout that shows it', function (): void {
        $runs = 0;
        CabinetLayoutForm::layOut(static function () use (&$runs): array {
            return [
                Toggle::make('edit')->dehydrated(false),
                Group::make(static fn(Get $get): array => $get('/data.edit') ? [TextInput::make('code')] : [])->statePath('details')->afterStateUpdated(static function () use (&$runs): void {
                    $runs++;
                }),
            ];
        });
        $tester = $this->createLiveComponent(CabinetLayoutForm::class, ['cabinetId' => $this->cabinet->id])->refresh()->set('data.edit', true)->refresh();

        expect($runs)->toBe(0);

        $tester->set('data.details.code', 'Typed')->refresh();

        expect($runs)->toBe(1);
    });
});

describe('a record fill whose closures choose the fields', function (): void {
    beforeEach(function (): void {
        $this->cabinet = new Cabinet(['kind' => 'steel', 'code' => '4711', 'bolts' => 'four', 'hinge' => ['pins' => 3]]);
        $this->cabinet->lock = new CabinetLock('disc', ['code' => '42']);
        $this->cabinet->addDrawer($drawer = new CabinetDrawer('Top', ['code' => '12']));
        $this->cabinet->addDrawer(new CabinetDrawer('Bottom', ['code' => '13']));
        $drawer->addDivider(new CabinetDivider('Left', ['code' => '99']));
        $this->seed($this->cabinet);
        $this->stored = static fn(Cabinet $cabinet): array => [
            'details' => $cabinet->details,
            'lock' => $cabinet->lock instanceof CabinetLock ? ['kind' => $cabinet->lock->kind, 'details' => $cabinet->lock->details] : null,
            'drawers' => $cabinet->drawers->map(static fn(CabinetDrawer $drawer): array => [
                'label' => $drawer->label,
                'details' => $drawer->details,
                'dividers' => $drawer->dividers->map(static fn(CabinetDivider $divider): array => ['label' => $divider->label, 'details' => $divider->details])->toArray(),
            ])->toArray(),
        ];
    });

    it('shows them on the page that opens it, saves the record as it was when nobody touches it, and what somebody types', function (Closure $layout, string $path, string $value, ?Closure $mutateDataBeforeFill): void {
        CabinetLayoutForm::layOut($layout, $mutateDataBeforeFill);
        $before = ($this->stored)($this->reload($this->cabinet));
        $tester = $this->createLiveComponent(CabinetLayoutForm::class, ['cabinetId' => $this->cabinet->id])->refresh();

        expect($tester->render()->crawler()->filter('input' . Selectors::boundTo("data.{$path}"))->attr('value'))->toBe($value);

        $tester->call('save');

        expect(($this->stored)($this->reload($this->cabinet)))->toEqual($before);

        $tester->call('save');

        expect(($this->stored)($this->reload($this->cabinet)))->toEqual($before);

        $tester->set("data.{$path}", 'Typed')->call('save');

        expect(json_encode(($this->stored)($this->reload($this->cabinet))))->toBe(str_replace("\"{$value}\"", '"Typed"', (string) json_encode($before)));
    })->with([
        'by a field after them' => [static fn(): array => [
            Section::make()->components(static fn(Get $get): array => $get('details.kind') === 'steel' ? [TextInput::make('details.code')] : []),
            TextInput::make('details.kind'),
        ], 'details.code', '4711'],
        'by a field whose absence they cannot take' => [static fn(): array => [
            TextInput::make('details.kind'),
            Section::make()->components(static fn(Get $get): array => match ($get('details.kind')) {
                'steel' => [TextInput::make('details.code')],
            }),
        ], 'details.code', '4711'],
        'by the value at the path of their layout' => [static fn(): array => [
            Hidden::make('details.kind'),
            Group::make(static fn(?array $state): array => ($state['kind'] ?? null) === 'steel' ? [TextInput::make('code')] : [Text::make('No code')])->statePath('details'),
        ], 'details.code', '4711'],
        'by a value there that no field names' => [static fn(): array => [
            Group::make(static fn(?array $state): array => ($state['kind'] ?? null) === 'steel' ? [TextInput::make('code')] : [])->statePath('details'),
        ], 'details.code', '4711'],
        'by a field another closure chose' => [static fn(): array => [
            Hidden::make('details.kind'),
            Group::make(static fn(Get $get): array => $get('details.bolts') === 'four' ? [TextInput::make('code')] : [DisplayOnlyComponent::make('code')])->statePath('details'),
            Section::make()->components(static fn(Get $get): array => $get('details.kind') === 'steel' ? [Hidden::make('details.bolts')] : []),
        ], 'details.code', '4711'],
        'in a tab a closure adds' => [static fn(): array => [
            Hidden::make('details.kind'),
            Tabs::make()->tabs(static fn(Get $get): array => $get('details.kind') === 'steel' ? [Tab::make('Steel')->components([TextInput::make('details.code')])] : [Tab::make('Wood')]),
        ], 'details.code', '4711'],
        'in a step a closure adds' => [static fn(): array => [
            Hidden::make('details.kind'),
            Wizard::make(static fn(Get $get): array => $get('details.kind') === 'steel' ? [Step::make('Steel')->components([TextInput::make('details.code')])] : [Step::make('Wood')]),
        ], 'details.code', '4711'],
        'in a slot' => [static fn(): array => [
            Hidden::make('details.kind'),
            Section::make('Order')->footer(static fn(Get $get): array => $get('details.kind') === 'steel' ? [TextInput::make('details.code')] : []),
        ], 'details.code', '4711'],
        'in a relationship, by a field of the owner' => [static fn(): array => [
            Section::make()->relationship('lock')->components(static fn(Get $get): array => $get('/data.details.kind') === 'steel' ? [TextInput::make('details.code')] : [Text::make('No code')]),
            Hidden::make('details.kind'),
        ], 'lock.details.code', '42'],
        'in a relationship, by a field of its own' => [static fn(): array => [
            Section::make()->relationship('lock')->components([
                Hidden::make('kind'),
                Group::make(static fn(Get $get): array => $get('kind') === 'disc' ? [TextInput::make('code')] : [DisplayOnlyComponent::make('code')])->statePath('details'),
            ]),
        ], 'lock.details.code', '42'],
        'in a relationship, by its record' => [static fn(): array => [
            Section::make()->relationship('lock')->components(static fn(mixed $record): array => $record instanceof Cabinet && $record->lock instanceof CabinetLock ? [TextInput::make('details.code')] : [Text::make('No lock')]),
        ], 'lock.details.code', '42'],
        'in a relationship, by a field of its own whose absence they cannot take' => [static fn(): array => [
            Section::make()->relationship('lock')->components([
                Hidden::make('kind')->loadStateFromRelationshipsUsing(static fn(CabinetLock $record): ?string => $record->kind),
                Section::make()->components(static fn(Get $get): array => match ($get('kind')) {
                    'disc' => [TextInput::make('details.code')],
                }),
            ]),
        ], 'lock.details.code', '42'],
        'beside a layout at the path of a relationship that holds nothing' => [static fn(): array => [
            Group::make(static fn(): array => [])->statePath('lock'),
            Group::make(static fn(): array => [])->statePath('lock.details'),
            Section::make()->relationship('lock')->components([TextInput::make('details.code')]),
        ], 'lock.details.code', '42'],
        'as a relationship' => [static fn(): array => [
            Hidden::make('details.kind'),
            Group::make(static fn(Get $get): array => $get('details.kind') === 'steel' ? [Section::make()->relationship('lock')->components([TextInput::make('details.code')])] : []),
        ], 'lock.details.code', '42'],
    ])->with([
        'filled from the record' => [null],
        'filled from what the record gives' => [static fn(array $data): array => $data],
    ]);

    it('sends an item no value a display in it shows, once a closure shows the repeater', function (Closure $drawers): void {
        CabinetLayoutForm::layOut(static fn(): array => [
            TextInput::make('details.kind'),
            $drawers(Repeater::make('drawers')->relationship()->components([Group::make(static fn(): array => [DisplayOnlyComponent::make('code')])->statePath('details')])),
        ]);
        $tester = $this->createLiveComponent(CabinetLayoutForm::class, ['cabinetId' => $this->cabinet->id])->refresh();
        $props = static fn(): string => (string) $tester->render()->crawler()->filter('[data-live-props-value]')->first()->attr('data-live-props-value');

        expect($props())->toContain('drawers')->not->toContain('"code":')
            ->and($tester->component()->data['drawers'])->toBe(['record-1' => [], 'record-2' => []]);

        $tester->set('data.drawers.added', [])->call('save');

        expect($props())->toContain('record-3')->not->toContain('"code":');
    })->with([
        'by its state' => [static fn(Repeater $repeater): Section => Section::make()->components(static fn(Get $get): array => $get('details.kind') === 'steel' ? [$repeater] : [])],
        'by its record' => [static fn(Repeater $repeater): Section => Section::make()->components(static fn(mixed $record): array => $record instanceof Cabinet ? [$repeater] : [])],
        'in a tab' => [static fn(Repeater $repeater): Tabs => Tabs::make()->tabs(static fn(): array => [Tab::make('Drawers')->components([$repeater])])],
        'in a slot' => [static fn(Repeater $repeater): Section => Section::make('Order')->footer(static fn(Get $get): array => $get('details.kind') === 'steel' ? [$repeater] : [])],
    ]);

    it('sends no value a display shows by a value there that no field names', function (Closure $around): void {
        CabinetLayoutForm::layOut(static fn(): array => [$around(Group::make(static fn(?array $state): array => ($state['code'] ?? null) === null ? [] : [DisplayOnlyComponent::make('code')])->statePath('details'))]);
        $tester = $this->createLiveComponent(CabinetLayoutForm::class, ['cabinetId' => $this->cabinet->id])->refresh();

        expect(json_encode($tester->component()->data))->not->toContain('code');

        $tester->call('save');

        expect(json_encode($tester->component()->data))->not->toContain('code');
    })->with([
        'on the record' => [static fn(Group $layout): Group => $layout],
        'on a related one' => [static fn(Group $layout): Section => Section::make()->relationship('lock')->components([TextInput::make('kind'), $layout])],
        'on an item' => [static fn(Group $layout): Repeater => Repeater::make('drawers')->relationship()->components([$layout])],
    ]);

    it('shows a layout a closure chose the value at its path before the layout chooses by it', function (Closure $around): void {
        $schema = $this->host->mapping(Hidden::make('details.kind'), $around(Group::make(static fn(?array $state): array => array_map(TextInput::make(...), array_keys($state ?? [])))->statePath('lock.details')))->record($this->cabinet);

        expect($schema->getStateFromRecord($this->cabinet))->toBe(['details' => ['kind' => 'steel'], 'lock' => ['details' => ['code' => '42']]]);
    })->with([
        'itself' => [static fn(Group $layout): Group => $layout],
        'in a section' => [static fn(Group $layout): Section => Section::make()->components(static fn(): array => [$layout])],
        'in a slot' => [static fn(Group $layout): Section => Section::make('Order')->footer(static fn(Get $get): array => $get('details.kind') === 'steel' ? [$layout] : [])],
    ]);

    it('keeps a stored password out of the state whichever closure shows its field', function (): void {
        $schema = $this->host->mapping(
            Hidden::make('details.kind'),
            Section::make()->components(static fn(Get $get): array => $get('details.kind') === 'steel' ? [Hidden::make('details.bolts')] : []),
            Section::make()->components(static fn(Get $get): array => [$get('details.bolts') === 'four' ? TextInput::make('details.code')->password() : TextInput::make('details.code')]),
        )->record($this->cabinet);

        expect($schema->getStateFromRecord($this->cabinet))->toBe(['details' => ['kind' => 'steel', 'bolts' => 'four']]);
    });

    it('keeps a stored password out of a layout read whole', function (Closure $layout): void {
        $schema = $this->host->mapping($layout(static fn(): array => [Group::make(static fn(): array => [])->statePath('details'), TextInput::make('details.code')->password()]))->record($this->cabinet);

        expect(json_encode($schema->getStateFromRecord($this->cabinet)))->toContain('details')->not->toContain('code');
    })->with([
        'on the record' => [static fn(Closure $fields): Group => Group::make($fields())],
        'on a related one' => [static fn(Closure $fields): Section => Section::make()->relationship('lock')->components($fields())],
        'on an item' => [static fn(Closure $fields): Repeater => Repeater::make('drawers')->relationship()->components($fields())],
    ]);

    it('shows a layout without a path, and $get() of the whole state, what the record holds', function (Closure $children): void {
        $schema = $this->host->mapping(Hidden::make('details.kind'), Section::make()->components($children))->record($this->cabinet);

        expect($schema->getStateFromRecord($this->cabinet))->toBe(['details' => ['kind' => 'steel', 'code' => '4711']]);
    })->with([
        '$state' => [static fn(mixed $state): array => $state === ['details' => ['kind' => 'steel', 'code' => '4711']] || $state === ['details' => ['kind' => 'steel']] ? [TextInput::make('details.code')] : []],
        '$get()' => [static fn(Get $get): array => ($get->array('/data')['details']['kind'] ?? null) === 'steel' ? [TextInput::make('details.code')] : []],
    ]);

    it('calls no hook more often where nothing is chosen, and runs a hydrated hook once where something is', function (bool $isChosen, array $calls): void {
        $counted = [];
        $count = static function (string $call) use (&$counted): void {
            $counted[$call] = ($counted[$call] ?? 0) + 1;
        };
        $code = static fn(): TextInput => TextInput::make('details.code')->afterStateHydrated(static fn() => $count('code hydrated'));
        $schema = $this->host->mapping(
            TextInput::make('details.kind')
                ->helperText('Its material')
                ->hint('Required')
                ->stateCast(new CountingStateCast($count))
                ->afterStateHydrated(static fn() => $count('kind hydrated')),
            Section::make()->components($isChosen ? static function (Get $get) use ($count, $code): array {
                $count('closure run');

                return $get('details.kind') === 'steel' ? [$code()] : [];
            } : [$code()]),
            Repeater::make('drawers')->relationship()->components([TextInput::make('label')])->mutateRelationshipDataBeforeFillUsing(static function (array $state) use ($count): array {
                $count('item mutated');

                return $state;
            }),
        )->record($this->cabinet);
        $schema->fill($schema->getStateFromRecord($this->cabinet));
        ksort($counted);

        expect($counted)->toBe($calls);
    })->with([
        'nothing chosen' => [false, ['code hydrated' => 1, 'item mutated' => 2, 'kind cast' => 1, 'kind hydrated' => 1]],
        'a field chosen' => [true, ['closure run' => 3, 'code hydrated' => 1, 'item mutated' => 6, 'kind cast' => 3, 'kind hydrated' => 1]],
    ]);

    it('shows each closure the state of a field after it as its casts leave it, on every run', function (): void {
        $seen = [];
        $schema = $this->host->mapping(
            Section::make()->components(static function (Get $get) use (&$seen): array {
                $seen[] = $get('details.kind');

                return [TextInput::make('details.code')];
            }),
            TextInput::make('details.kind')->stateCast(new class implements StateCast {
                public function get(mixed $state): mixed
                {
                    return $state;
                }

                public function set(mixed $state): string
                {
                    return 'Cast ' . (is_string($state) ? $state : '');
                }
            }),
        )->record($this->cabinet);
        $schema->fill($this->cabinet);

        expect(array_unique($seen))->toBe(['Cast steel']);
    });

    it('builds the fields an array chooses, though they were built from another state before the fill', function (): void {
        $schema = $this->host->mapping(
            TextInput::make('details.kind'),
            Section::make()->components(static fn(Get $get): array => $get('details.kind') === 'steel' ? [TextInput::make('details.code')] : []),
        )->record($this->cabinet);
        $schema->getFlatComponents();
        $schema->fill(['details' => ['kind' => 'steel', 'code' => 'Given']]);

        expect($schema->getComponentByStatePath('data.details.code'))->toBeInstanceOf(TextInput::class);
    });

    it('leaves a form as its own state has it when the record is read beside it', function (): void {
        $schema = $this->host->mapping(
            TextInput::make('details.kind'),
            Section::make()->components(static fn(Get $get): array => $get('details.kind') === 'steel' ? [TextInput::make('details.code')] : []),
        )->record($this->cabinet);
        $this->host->data = ['details' => ['kind' => 'wood']];

        expect($schema->getStateFromRecord($this->cabinet))->toBe(['details' => ['kind' => 'steel', 'code' => '4711']])
            ->and($schema->getComponentByStatePath('data.details.code'))->toBeNull();
    });

    it('shows a field empty, and saves it so, where the closure reads the property of the host itself', function (): void {
        CabinetLayoutForm::layOut(static fn(CabinetLayoutForm $form): array => [
            Hidden::make('details.kind'),
            Section::make()->components(static fn(): array => is_array($form->data['details'] ?? null) && $form->data['details']['kind'] === 'steel' ? [TextInput::make('details.code')] : []),
        ]);
        $tester = $this->createLiveComponent(CabinetLayoutForm::class, ['cabinetId' => $this->cabinet->id])->refresh();

        expect($tester->render()->crawler()->filter('input' . Selectors::boundTo('data.details.code')))->toHaveCount(1)
            ->and($tester->component()->data)->toBe(['details' => ['kind' => 'steel', 'code' => null]]);

        $tester->call('save');

        expect($this->reload($this->cabinet)->details)->toEqual(['kind' => 'steel', 'code' => null, 'bolts' => 'four', 'hinge' => ['pins' => 3]]);
    });

    it('leaves nothing in the host when a closure throws while the record is read, or sets something itself', function (): void {
        $this->host->data = ['kept' => 'Yes'];
        $schema = $this->host->mapping(
            Hidden::make('details.kind'),
            Section::make()->components(static function (Get $get, Set $set): array {
                $set('details.kind', 'Set');
                $set('other', 'Set');

                return $get('other') === 'Set' ? throw new DomainException('No such kind') : [];
            }),
        )->record($this->cabinet);

        expect(fn(): array => $schema->getStateFromRecord($this->cabinet))->toThrow(DomainException::class, 'No such kind')
            ->and($this->host->data)->toBe(['kept' => 'Yes'])
            ->and($schema->getRawState())->toBe(['kept' => 'Yes']);
    });

    it('writes the host once, and reads it off a schema that keeps its fields in properties of the host', function (): void {
        $page = new class implements InteractsWithSchemas {
            use HasSchemas;

            public ?string $kind = null;

            /**
             * @var array<string, mixed>
             */
            public array $details = [] {
                set {
                    $this->writes[] = $value;
                    $this->details = $value;
                }
            }

            /**
             * @var list<array<string, mixed>>
             */
            public array $writes = [];
        };
        $schema = $page->makeSchema()->components([
            Section::make()->components(static fn(Get $get): array => ($get->array('details')['kind'] ?? null) === 'steel' ? [TextInput::make('details.code')] : []),
            Hidden::make('details.kind'),
        ])->record($this->cabinet);
        $state = $schema->getStateFromRecord($this->cabinet);

        expect($state)->toBe(['details' => ['code' => '4711', 'kind' => 'steel']])
            ->and($page->writes)->toBe([]);

        $schema->fill($state);

        expect($page->writes)->toBe([$state['details']]);
    });

    it('settles for what the last of its closures chose when they never agree, and saves the record as it was', function (): void {
        CabinetLayoutForm::layOut(static fn(): array => [
            Section::make()->components(static fn(Get $get): array => $get('details.kind') === null ? [TextInput::make('details.kind')] : [TextInput::make('details.code')]),
        ]);
        $before = ($this->stored)($this->cabinet);
        $this->createLiveComponent(CabinetLayoutForm::class, ['cabinetId' => $this->cabinet->id])->refresh()->call('save');

        expect(($this->stored)($this->reload($this->cabinet)))->toEqual($before);
    });

    it('hands the host a record fill of an edit page every field the page shows, and none it does not', function (Closure $components, array $state): void {
        $schema = $this->host->mapping(...$components())->record($this->cabinet);

        expect($schema->getStateFromRecord($this->cabinet))->toBe($state)
            ->and($this->host->data)->toBe([]);
    })->with([
        'a field that is chosen, and not the one shown instead of it' => [static fn(): array => [
            TextInput::make('details.kind'),
            Section::make()->components(static fn(Get $get): array => $get('details.kind') === 'steel' ? [TextInput::make('details.code')] : [TextInput::make('details.bolts')]),
        ], ['details' => ['kind' => 'steel', 'code' => '4711']]],
        'the value of a layout without a field, and no more than that around it' => [static fn(): array => [
            Group::make([Group::make(static fn(): array => [])->statePath('hinge')])->statePath('details'),
        ], ['details' => ['hinge' => ['pins' => 3]]]],
        'a field beside layouts at one path, one with a display and one without, while other closures trade places' => [static fn(): array => [
            TextInput::make('details.kind'),
            Group::make([DisplayOnlyComponent::make('code')])->statePath('details.hinge'),
            Group::make(static fn(): array => [])->statePath('details.hinge'),
            Section::make()->components(static fn(Get $get): array => $get('details.bolts') === null ? [Hidden::make('details.bolts')] : []),
        ], ['details' => ['kind' => 'steel', 'hinge' => ['pins' => 3], 'bolts' => 'four']]],
        'none that a closure chose before another field had its value' => [static fn(): array => [
            Group::make(static fn(Get $get): array => $get('details.bolts') === 'four' ? [DisplayOnlyComponent::make('code')] : [TextInput::make('code')])->statePath('details'),
            Section::make()->components(static fn(Get $get): array => [Hidden::make('details.bolts')]),
        ], ['details' => ['bolts' => 'four']]],
    ]);
});

it('neither sends, takes nor writes the column of a layout that can hold no field', function (Closure $layout): void {
    $this->seed($cabinet = new Cabinet(['kind' => 'steel']));
    CabinetLayoutForm::layOut(static fn(): array => [$layout()]);
    $tester = $this->createLiveComponent(CabinetLayoutForm::class, ['cabinetId' => $cabinet->id])->refresh();

    expect($tester->component())->data->toBe([])->oldState->toBe([]);

    $tester->set('data.details', ['kind' => 'Forged'])->call('save');

    expect($this->reload($cabinet)->details)->toBe(['kind' => 'steel']);
})->with([
    'a text' => [static fn(): Group => Group::make([Text::make('No details')])->statePath('details')],
    'no children' => [static fn(): Group => Group::make([])->statePath('details')],
    'a display whose children a closure chooses' => [static fn(): DisplayOnlyComponent => DisplayOnlyComponent::make('details')->components(static fn(): array => [Text::make('No details')])],
]);

it('neither sends nor writes the value at the path of a component that is no field', function (): void {
    $this->seed($cabinet = new Cabinet(['kind' => 'steel', 'code' => '4711']));
    CabinetLayoutForm::layOut(static fn(): array => [TextInput::make('details.kind'), PathComponent::make('details.code')]);
    $tester = $this->createLiveComponent(CabinetLayoutForm::class, ['cabinetId' => $cabinet->id])->refresh();

    expect($tester->component()->data)->toBe(['details' => ['kind' => 'steel']]);

    $tester->call('save');

    expect($this->reload($cabinet)->details)->toEqual(['kind' => 'steel', 'code' => '4711']);
});
