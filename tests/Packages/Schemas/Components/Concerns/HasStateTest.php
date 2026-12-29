<?php

declare(strict_types=1);

use Sylament\Forms\Components\TextInput;
use Sylament\Schemas\Components\Component;
use Sylament\Schemas\Components\Group;
use Sylament\Schemas\Components\Section;
use Sylament\Schemas\State\Get;
use Sylament\Tests\Fixtures\Schemas\DisplayOnlyComponent;
use Sylament\Tests\Fixtures\Schemas\ForwardWriterForm;
use Sylament\Tests\Fixtures\Schemas\HookLog;
use Sylament\Tests\Fixtures\Schemas\NoteForm;
use Sylament\Tests\Fixtures\Schemas\OldStateForm;
use Sylament\Tests\Fixtures\Schemas\Record\CatalogueCard;
use Sylament\Tests\Fixtures\Schemas\Selectors;
use Sylament\Tests\Fixtures\Schemas\StateForm;
use Sylament\Tests\Fixtures\Schemas\TaggingStateCast;

describe('state path', function (): void {
    it('binds a field under the state path of every ancestor that has one, and of no pathless one', function (): void {
        expect($this->renderSchemaComponent(Group::make([
            Group::make([TextInput::make('city')])->statePath('address'),
            Group::make([TextInput::make('zip')]),
        ])))
            ->toContainElement('input' . Selectors::boundTo('data.address.city'))
            ->toContainElement('input' . Selectors::boundTo('data.zip'));
    });

    it('binds a field under the state path it is given after its path was read', function (): void {
        $field = TextInput::make('city');

        expect($this->renderSchemaComponent($field))->toContainElement('input' . Selectors::boundTo('data.city'));

        $field->statePath('town');

        expect($this->renderSchemaComponent($field))->toContainElement('input' . Selectors::boundTo('data.town'));
    });
});

describe('state casts', function (): void {
    it('stores a value it is given through its casts last cast first, and reads and saves it through them first cast first', function (): void {
        $host = new NoteForm();
        $schema = $host->makeSchema()->statePath('data')->components([
            TextInput::make('code')->stateCast(TaggingStateCast::First)->stateCast(TaggingStateCast::Second),
        ]);
        [$field] = $schema->getComponents();

        $field->state('X1');

        expect($host->data)->toBe(['code' => 'X1 second:set first:set'])
            ->and($field->getState())->toBe('X1 second:set first:set first:get second:get')
            ->and($schema->getStateSnapshot())->toBe(['code' => 'X1 second:set first:set first:get second:get']);
    });

    it('casts a path two fields share once as it fills, through the casts of the first', function (): void {
        $host = new NoteForm();
        $host->makeSchema()->statePath('data')->components([
            TextInput::make('code')->stateCast(TaggingStateCast::First),
            TextInput::make('code')->stateCast(TaggingStateCast::Second),
        ])->fill(['code' => 'X1']);

        expect($host->data)->toBe(['code' => 'X1 first:set']);
    });
});

describe('defaults fill', function (): void {
    it('writes each default over the state, nulls a field with none, and keeps the default of a group from its own fields', function (): void {
        $this->createLiveComponent(StateForm::class)
            ->fillForm(['author' => ['name' => 'Grace', 'surname' => 'Hopper'], 'title' => 'Notes'])
            ->call('fillDefaults')
            ->assertFormSet(['author' => ['name' => 'Ada', 'surname' => null], 'title' => null]);
    });

    it('formats the state a fill writes', function (): void {
        $this->createLiveComponent(StateForm::class)
            ->call('fillDefaults')
            ->assertFormSet(['nickname' => 'Ada']);
    });
});

describe('dehydration', function (): void {
    it('saves a path a saved field shares with an unsaved one, empty or not, and leaves out the fields of an unsaved layout component', function (): void {
        $filled = $this->createLiveComponent(StateForm::class)
            ->fillForm(['tag' => 'urgent', 'note' => 'private'])
            ->assertFormSet(['note' => 'private'])
            ->component()->getSchema('form')->getStateSnapshot();

        $empty = $this->createLiveComponent(StateForm::class)->component()->getSchema('form')->getStateSnapshot();

        expect($filled)->toHaveKey('tag', 'urgent')
            ->not->toHaveKey('note')
            ->and(array_key_exists('tag', $empty))->toBeTrue()
            ->and($empty['tag'])->toBeNull();
    });
});

describe('afterStateUpdated', function (): void {
    it('runs the hooks of a field the client changed, and of a field a hook writes with its hooks asked for', function (): void {
        $tester = $this->createLiveComponent(StateForm::class)
            ->fillForm(['title' => 'Hello World'])
            ->assertFormSet(['slug' => 'hello world']);

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe(['slug: hello world']);

        $tester->fillForm(['slug' => 'by-hand']);

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe(['slug: by-hand']);
    });

    it('runs the hooks of a field a hook writes once when the write asks for them, and none when it does not, when the field sits after its writer', function (): void {
        $tester = $this->createLiveComponent(ForwardWriterForm::class)
            ->fillForm(['loud' => 'Hello'])
            ->assertFormSet(['echoed' => 'hello']);

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe(['echoed: hello']);

        $tester->fillForm(['quiet' => 'Hush'])->assertFormSet(['muted' => 'hush']);

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe([]);
    });

    it('runs the hook of a field the client and a hook both write in one request once when they write the same value, and once for each value when they differ', function (): void {
        $tester = $this->createLiveComponent(StateForm::class)
            ->set('data', ['slug' => 'hello world', 'title' => 'Hello World'])
            ->assertFormSet(['slug' => 'hello world']);

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe(['slug: hello world']);

        $tester->set('data', ['slug' => 'by-hand', 'title' => 'Bye'])->assertFormSet(['slug' => 'bye']);

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe(['slug: by-hand', 'slug: bye']);
    });

    it('runs no hook of a field whose value the request left as it was', function (): void {
        $this->createLiveComponent(StateForm::class)
            ->fillForm(['title' => 'Hello World'])
            ->fillForm(['code' => 'X1']);

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe([]);
    });

    it('hands a hook the value its field held before the request, read through its casts and as stored', function (): void {
        $this->createLiveComponent(OldStateForm::class)->fillForm(['motto' => 'After']);

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe(["old: Before first:get second:get; raw: 'Before'"]);
    });
});

describe('validation mutation', function (): void {
    it('validates the mutated value and leaves the one the client wrote in the state', function (): void {
        $this->createLiveComponent(StateForm::class)
            ->fillForm(['code' => ' X1 '])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertFormSet(['code' => ' X1 ']);
    });
});

describe('a component that only displays', function (): void {
    beforeEach(function (): void {
        $this->host = $this->validatingRecordMappingHost();
    });

    it('starts no key in the bag, its own default included, which nothing asks for', function (): void {
        $this->host->mapping(
            TextInput::make('title'),
            DisplayOnlyComponent::make('notes')->default('x'),
            DisplayOnlyComponent::make('author.name')->default(static fn(): string => throw new LogicException('Nothing asks for it.')),
        )->fill();

        expect($this->host->data)->toBe(['title' => null]);
    });

    it('leaves a field of its path to its own cast and default, whatever it or a layout of its kind declares', function (Closure $display): void {
        $schema = $this->host->mapping(
            $display()->default('x')->stateCast(TaggingStateCast::Second),
            TextInput::make('code')->stateCast(TaggingStateCast::First),
        );
        $schema->fill(['code' => 'X1']);

        expect($this->host->data)->toBe(['code' => 'X1 first:set']);

        $schema->fill();

        expect($this->host->data)->toBe(['code' => ' first:set']);
    })->with([
        'a display' => [fn(): DisplayOnlyComponent => DisplayOnlyComponent::make('code')],
        'a layout that holds only displays' => [fn(): Group => Group::make([DisplayOnlyComponent::make('name')])->statePath('code')],
    ]);

    it('leaves the typed value of a field its path names when an unsaved layout around it shares a path with another one', function (): void {
        $schema = $this->host->mapping(
            Group::make([TextInput::make('isbn'), DisplayOnlyComponent::make('title')])->statePath('meta')->dehydrated(false),
            Group::make([TextInput::make('shelf')])->statePath('meta')->dehydrated(false),
            TextInput::make('meta.title'),
        );
        $this->host->data = ['meta' => ['isbn' => '0441013597', 'title' => 'Typed', 'shelf' => 'B2']];

        expect($schema->getState())->toBe(['meta' => ['title' => 'Typed']]);
    });

    it('leaves the typed value of a field beneath its path in the saved state, itself unsaved or hidden', function (Closure $display): void {
        $schema = $this->host->mapping(TextInput::make('meta.title'), $display());
        $schema->fill(['meta' => ['title' => 'Filled']]);
        $this->host->data['meta']['title'] = 'Typed';

        expect($schema->getState())->toBe(['meta' => ['title' => 'Typed']]);
    })->with([
        'unsaved' => [fn(): DisplayOnlyComponent => DisplayOnlyComponent::make('meta')->dehydrated(false)],
        'hidden' => [fn(): DisplayOnlyComponent => DisplayOnlyComponent::make('meta')->hidden()],
    ]);

    it('leaves the typed value of a field of its path to be saved, itself unsaved or hidden', function (Closure $display): void {
        $card = new CatalogueCard();
        $card->title = 'Dune';
        $schema = $this->host->mapping($display(), TextInput::make('title'), $display())->record($card);
        $schema->fill($card);
        $this->host->data['title'] = 'Typed';

        expect($schema->getState())->toBe(['title' => 'Typed'])
            ->and($schema->getStateSnapshot())->toBe(['title' => 'Typed'])
            ->and($schema->getData()->title)->toBe('Typed');
    })->with([
        'unsaved' => [fn(): DisplayOnlyComponent => DisplayOnlyComponent::make('title')->dehydrated(false)],
        'hidden' => [fn(): DisplayOnlyComponent => DisplayOnlyComponent::make('title')->hidden()],
    ]);

    it('fills and saves a field it holds, in a layout that holds nothing else', function (): void {
        $card = new CatalogueCard();
        $card->meta = ['cover' => ['color' => 'red', 'size' => 'L']];
        $schema = $this->host->mapping(Group::make([DisplayOnlyComponent::make('cover')->components([TextInput::make('color')])])->statePath('meta'))->record($card);
        $schema->fill($card);

        expect($this->host->data)->toBe(['meta' => ['cover' => ['color' => 'red']]]);

        $this->host->data['meta']['cover']['color'] = 'blue';

        expect($schema->getState())->toBe(['meta' => ['cover' => ['color' => 'blue']]])
            ->and($schema->getData()->meta)->toBe(['cover' => ['color' => 'blue', 'size' => 'L']]);
    });

    it('prunes the fields inside it when it is hidden, as a layout component without a path does', function (): void {
        $schema = $this->host->mapping(DisplayOnlyComponent::make('author')->hidden()->components([TextInput::make('name')]), TextInput::make('title'));
        $this->host->data = ['title' => 'Dune', 'author' => ['name' => 'Ada']];

        expect($schema->getStateSnapshot())->toBe(['title' => 'Dune', 'author' => []]);
    });

    it('reads no raw state and writes none, whether it is asked to store a raw value or one through its casts', function (Closure $component, string $path): void {
        $schema = $this->host->mapping(TextInput::make('title'), TextInput::make('author.name'), $component());
        $this->host->data = ['title' => 'Dune', 'author' => ['name' => 'Ada']];
        $data = ['title' => 'Dune', 'author' => ['name' => 'Ada']];
        $component = array_find($schema->getFlatComponents(withActions: false), static fn(Component $component): bool => !$component instanceof TextInput && $component->getStatePath() === $path);

        expect($component->getRawState())->toBeNull();

        $component->rawState('Written');
        $component->state('Written');

        expect($this->host->data)->toBe($data);
    })->with([
        'a display' => [fn(): Component => DisplayOnlyComponent::make('title'), 'data.title'],
        'a layout that holds only displays' => [fn(): Component => Group::make([DisplayOnlyComponent::make('name')])->statePath('author'), 'data.author'],
        'a layout without a path inside one' => [fn(): Component => DisplayOnlyComponent::make('author')->components([Section::make()]), 'data.author'],
    ]);

    it('gives a layout without a path the state of the layout around it, and null inside one that only displays', function (): void {
        $seen = [];
        $see = static function (mixed $state) use (&$seen): bool {
            $seen[] = $state;

            return true;
        };
        $schema = $this->host->mapping(
            Section::make()->visible($see),
            Group::make([TextInput::make('name'), Section::make()->visible($see)])->statePath('author'),
            Group::make([DisplayOnlyComponent::make('name'), Section::make()->visible($see)])->statePath('editor'),
        );
        $this->host->data = ['author' => ['name' => 'Ada'], 'editor' => ['name' => 'Grace']];
        $data = ['author' => ['name' => 'Ada'], 'editor' => ['name' => 'Grace']];
        $schema->getFlatComponents(withHidden: false);

        expect($seen)->toBe([$data, ['name' => 'Ada'], null]);
    });
});

describe('a layout whose children come from a closure', function (): void {
    beforeEach(function (): void {
        $this->host = $this->validatingRecordMappingHost();
    });

    it('builds them from the state a defaults fill has written, not from what the bag held before it', function (Closure $layout): void {
        $schema = $this->host->mapping($layout());
        $schema->fill();

        expect($this->host->data)->toBe(['author' => ['kind' => 'person', 'name' => null]])
            ->and($schema->getState())->toBe(['author' => ['kind' => 'person', 'name' => null]]);
    })->with([
        'its own default' => [fn(): Group => Group::make(static fn(array $state): array => $state['kind'] === 'person' ? [TextInput::make('kind'), TextInput::make('name')] : [])
            ->statePath('author')
            ->default(['kind' => 'person'])],
        'the default of the layout around it' => [fn(): Group => Group::make([Group::make(static fn(Get $get): array => $get('kind') === 'person' ? [TextInput::make('kind'), TextInput::make('name')] : [])])
            ->statePath('author')
            ->default(['kind' => 'person'])],
        'the default of the layout around it, when the closure of a layout before it reads it' => [fn(): Group => Group::make([
            Group::make(static fn(Get $get): array => $get('name') === null ? [TextInput::make('kind')] : []),
            Group::make(static fn(?array $state): array => ($state['kind'] ?? null) === 'person' ? [TextInput::make('name')] : []),
        ])->statePath('author')->default(['kind' => 'person'])],
        'the default of a field before it' => [fn(): Group => Group::make([
            Group::make([TextInput::make('kind')->default('person')]),
            Group::make(static fn(Get $get): array => $get('kind') === 'person' ? [TextInput::make('name')] : []),
        ])->statePath('author')],
    ]);

    it('builds them from the state a defaults fill has written, though a field before it read that state too early', function (Closure $children): void {
        $this->host->mapping(
            TextInput::make('title')->default(static fn(Get $get): string => $get('author') === null ? 'Early' : 'Late'),
            Group::make($children)->statePath('author')->default(['kind' => 'person']),
        )->fill();

        expect($this->host->data)->toBe(['title' => 'Early', 'author' => ['kind' => 'person', 'name' => null]]);
    })->with([
        'from a closure that builds others without the state' => [static fn(?array $state): array => ($state['kind'] ?? null) === 'person' ? [TextInput::make('name')] : []],
        'from a closure that cannot run without the state' => [static fn(array $state): array => $state['kind'] === 'person' ? [TextInput::make('name')] : []],
    ]);

    it('answers its state to the closure that builds them', function (): void {
        $schema = $this->host->mapping(
            Group::make(static fn(Get $get, mixed $state): array => $get('author') === $state && $state === ['name' => 'Ada'] ? [TextInput::make('name')] : [])->statePath('author'),
            Group::make(static fn(Get $get): array => $get('author') === ['name' => 'Ada'] ? [TextInput::make('name')] : [])->statePath('editor'),
        );
        $this->host->data = ['author' => ['name' => 'Ada'], 'editor' => ['name' => 'Grace']];

        expect($schema->getState())->toBe(['author' => ['name' => 'Ada'], 'editor' => ['name' => 'Grace']]);
    });

    it('leaves nothing of its own default behind when they turn out to only display, to the bag or to a field beneath its path', function (): void {
        $this->host->mapping(
            TextInput::make('title'),
            Group::make(static fn(): array => [DisplayOnlyComponent::make('name')])->statePath('editor')->default(['name' => 'x']),
            Group::make(static fn(): array => [DisplayOnlyComponent::make('name')])->statePath('author')->default(['name' => 'x']),
            TextInput::make('author.name')->default('Ada'),
        )->fill();

        expect($this->host->data)->toBe(['title' => null, 'author' => ['name' => 'Ada']]);
    });
});
