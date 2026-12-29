<?php

declare(strict_types=1);

use Sylament\Forms\Components\Hidden;
use Sylament\Forms\Components\TagsInput;
use Sylament\Forms\Components\TextInput;
use Sylament\Schemas\Components\Component;
use Sylament\Schemas\Components\Group;
use Sylament\Schemas\Components\Section;
use Sylament\Schemas\Components\Text;
use Sylament\Schemas\State\Casts\Contracts\StateCast;
use Sylament\Schemas\State\Get;
use Sylament\Schemas\State\Set;
use Sylament\Tests\Fixtures\Entity\Cabinet;
use Sylament\Tests\Fixtures\Schemas\CabinetForm;
use Sylament\Tests\Fixtures\Schemas\CabinetLayoutForm;
use Sylament\Tests\Fixtures\Schemas\DisplayOnlyComponent;
use Sylament\Tests\Fixtures\Schemas\ForwardWriterForm;
use Sylament\Tests\Fixtures\Schemas\HookLog;
use Sylament\Tests\Fixtures\Schemas\NoteForm;
use Sylament\Tests\Fixtures\Schemas\OldStateForm;
use Sylament\Tests\Fixtures\Schemas\PathComponent;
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

    it('is any component that is no field and holds none, once its closure has answered none', function (Component $component, bool $isStateBound): void {
        $this->host->mapping($component->statePath('meta'))->getFlatComponents();

        expect($component->isStateBound())->toBe($isStateBound);
    })->with([
        'a text' => [fn(): Group => Group::make([Text::make('None')]), false],
        'nothing a closure answers' => [fn(): Group => Group::make(static fn(): array => []), false],
        'a layout around a text' => [fn(): Group => Group::make([Section::make()->components([Text::make('None')])]), false],
        'a field' => [fn(): Group => Group::make([Section::make()->components([TextInput::make('title')])]), true],
        'no children' => [fn(): Group => Group::make(), false],
        'a component of its own' => [fn(): PathComponent => PathComponent::make('meta'), false],
    ]);

    it('leaves the default of a field it holds to a field after it', function (): void {
        $this->host->mapping(DisplayOnlyComponent::make('author')->components([TextInput::make('name')->default('Ada')]), TextInput::make('author.name'))->fill();

        expect($this->host->data)->toBe(['author' => ['name' => 'Ada']]);
    });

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

    it('writes no raw state, whether it is asked to store a raw value or one through its casts, and reads none itself', function (Closure $component, string $path, ?array $state): void {
        $schema = $this->host->mapping(TextInput::make('title'), TextInput::make('author.name'), $component());
        $this->host->data = ['title' => 'Dune', 'author' => ['name' => 'Ada']];
        $component = array_find($schema->getFlatComponents(withActions: false), static fn(Component $component): bool => !$component instanceof TextInput && $component->getStatePath() === $path);

        expect($component->getRawState())->toBe($state);

        $component->rawState('Written');
        $component->state('Written');

        expect($this->host->data)->toBe(['title' => 'Dune', 'author' => ['name' => 'Ada']]);
    })->with([
        'a display' => [fn(): Component => DisplayOnlyComponent::make('author'), 'data.author', null],
        'a layout without a path inside one' => [fn(): Component => DisplayOnlyComponent::make('author')->components([Section::make()]), 'data.author', null],
        'a layout that holds only displays, which reads what the host holds' => [fn(): Component => Group::make([DisplayOnlyComponent::make('name')])->statePath('author'), 'data.author', ['name' => 'Ada']],
    ]);

    it('gives each closure of a layout that holds it what the host holds at the path, and null to a layout inside a display', function (Closure $layout, bool $isShown): void {
        $schema = $this->host->mapping(Hidden::make('meta.access'), $layout());
        $schema->fill(['meta' => ['access' => 'open']]);
        $this->host->persistOldState();

        expect(in_array(Text::class, array_map(get_class(...), $schema->getFlatComponents(withHidden: false)), true))->toBe($isShown);
    })->with([
        'as $state' => [fn(): Group => Group::make([DisplayOnlyComponent::make('code'), Text::make('Open')])->statePath('meta')->visible(static fn(mixed $state): bool => $state === ['access' => 'open']), true],
        'as $rawState' => [fn(): Group => Group::make([DisplayOnlyComponent::make('code'), Text::make('Open')])->statePath('meta')->visible(static fn(mixed $rawState): bool => $rawState === ['access' => 'open']), true],
        'as $get() of its own path' => [fn(): Group => Group::make([DisplayOnlyComponent::make('code'), Text::make('Open')])->statePath('meta')->visible(static fn(Get $get): bool => $get('meta') === ['access' => 'open']), true],
        'in a layout without a path inside it' => [fn(): Group => Group::make([DisplayOnlyComponent::make('code'), Section::make()->components([Text::make('Open')])->visible(static fn(mixed $state): bool => $state === ['access' => 'open'])])->statePath('meta'), true],
        'in a layout without a path inside a display' => [fn(): DisplayOnlyComponent => DisplayOnlyComponent::make('meta')->components([Section::make()->components([Text::make('Open')])->visible(static fn(mixed $state): bool => $state !== null)]), false],
    ]);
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
        'the default of the layout around it, which shows something as well' => [fn(): Group => Group::make([
            DisplayOnlyComponent::make('code'),
            Group::make(static fn(?array $state): array => ($state['kind'] ?? null) === 'person' ? [TextInput::make('kind'), TextInput::make('name')] : []),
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

    it('takes a value set at its path that the closure waits for, and saves it', function (Closure $children): void {
        $this->seed($cabinet = new Cabinet(['kind' => 'steel', 'code' => '4711']));
        CabinetLayoutForm::layOut(static fn(): array => [
            TextInput::make('lookup')->dehydrated(false)->live()->afterStateUpdated(static fn(Set $set): mixed => $set('details', ['code' => 'Found'])),
            Group::make($children)->statePath('details'),
        ]);
        $tester = $this->createLiveComponent(CabinetLayoutForm::class, ['cabinetId' => $cabinet->id])->refresh()->set('data.lookup', 'Typed')->refresh();

        expect($tester->render()->crawler()->filter('input' . Selectors::boundTo('data.details.code'))->attr('value'))->toBe('Found');

        $tester->call('save');

        expect($this->reload($cabinet)->details)->toEqual(['kind' => 'steel', 'code' => 'Found']);
    })->with([
        'answering nothing until then' => [static fn(?array $state): array => ($state['code'] ?? null) === 'Found' ? [TextInput::make('code')] : []],
        'answering a text until then' => [static fn(Get $get): array => $get('/data.details.code') === 'Found' ? [TextInput::make('code')] : [Text::make('No code')]],
    ]);

    it('builds them from the default of their layout, though they were built without it before the fill', function (): void {
        $schema = $this->host->mapping(Group::make(static fn(?array $state): array => ($state['kind'] ?? null) === 'person' ? [TextInput::make('name')] : [])->statePath('author')->default(['kind' => 'person']));
        $schema->getFlatComponents();
        $schema->fill();

        expect($this->host->data)->toBe(['author' => ['kind' => 'person', 'name' => null]]);
    });

    it('fills its state from its default and its casts though they show no field yet', function (): void {
        $schema = $this->host->mapping(Group::make(static fn(): array => [])->statePath('author')->default(['name' => 'Ada'])->stateCast(new class implements StateCast {
            public function get(mixed $state): mixed
            {
                return $state;
            }

            public function set(mixed $state): mixed
            {
                return is_array($state) ? array_map(mb_strtoupper(...), $state) : $state;
            }
        }));
        $schema->fill();

        expect($this->host->data)->toBe(['author' => ['name' => 'ADA']]);

        $schema->fill(['author' => ['name' => 'Grace']]);

        expect($this->host->data)->toBe(['author' => ['name' => 'GRACE']]);
    });

    it('saves no value for what they show in place of a field, though the browser sends one', function (): void {
        $this->seed($cabinet = new Cabinet(['access' => 'locked', 'code' => '4711']));
        $tester = $this->createLiveComponent(CabinetForm::class, ['cabinetId' => $cabinet->id, 'layout' => 'locked'])->refresh();

        expect($tester->render()->crawler())
            ->toContainElement('[data-display="code"]', '4711')
            ->not->toContainElement('input' . Selectors::boundTo('data.details.code'));

        $tester->set('data.details.code', 'Forged')->call('save');

        expect($this->reload($cabinet)->details)->toEqual(['access' => 'locked', 'code' => '4711']);
    });

    it('answers them its state as the host holds it, whether they show it or edit it', function (Closure $layout): void {
        $schema = $this->host->mapping($layout(static fn(mixed $state): array => is_array($state) && ($state['access'] ?? null) === 'locked' ? [DisplayOnlyComponent::make('code')] : [TextInput::make('code')]));
        $this->host->data = ['details' => ['access' => 'locked', 'code' => 'Forged']];

        $schema->getFlatComponents();

        expect(array_map(get_class(...), $schema->getFlatComponents()))->not->toContain(TextInput::class)
            ->and($schema->getState())->toBe([]);
    })->with([
        'as $state' => [static fn(Closure $children): Group => Group::make(static fn(mixed $state): array => $children($state))->statePath('details')],
        'as $rawState' => [static fn(Closure $children): Group => Group::make(static fn(mixed $rawState): array => $children($rawState))->statePath('details')],
        'as $get() of its own path' => [static fn(Closure $children): Group => Group::make(static fn(Get $get): array => $children($get('details')))->statePath('details')],
        'to a slot of its own' => [static fn(Closure $children): Section => Section::make()->statePath('details')->footer(static fn(mixed $state): array => $children($state))],
        'to a layout without a path inside it' => [static fn(Closure $children): Group => Group::make([Section::make()->components(static fn(mixed $state): array => $children($state))])->statePath('details')],
        'to a slot of a layout without a path beside a display' => [static fn(Closure $children): Group => Group::make([
            DisplayOnlyComponent::make('access'),
            Section::make()->footer(static fn(mixed $state): array => $children($state)),
        ])->statePath('details')],
    ]);

    it('runs the closures no more often than without the paths, in slots and nested, and whatever they read', function (): void {
        $count = function (bool $hasPaths): array {
            $runs = ['slot' => 0, 'nested' => 0, 'reading each other' => 0];
            $run = static function (string $closure, array $components) use (&$runs): array {
                $runs[$closure]++;

                return $components;
            };
            $nested = [TextInput::make('leaf')];

            for ($depth = 1; $depth <= 6; $depth++) {
                $nested = [Group::make(static fn(mixed $state): array => $run('nested', $nested))->statePath($hasPaths ? "level{$depth}" : null)];
            }

            $host = $this->validatingRecordMappingHost();
            $schema = $host->mapping(
                Section::make()->statePath($hasPaths ? 'outer' : null)->components([
                    Section::make()->statePath($hasPaths ? 'inner' : null)
                        ->afterHeader(static fn(): array => $run('slot', [Text::make('Slot')]))
                        ->components([TextInput::make('title')]),
                ]),
                ...$nested,
                ...array_map(static fn(string $path): Group => Group::make(static fn(Get $get): array => $run('reading each other', [TextInput::make("{$path}Field")->label(implode(' ', array_map(static fn(string $other): string => get_debug_type($hasPaths ? $get($other) : null), ['a', 'b', 'c', 'd'])))]))->statePath($hasPaths ? $path : null), ['a', 'b', 'c', 'd']),
            );
            $schema->fill();
            $host->persistOldState();
            $host->callAfterSchemaStateUpdated();
            $schema->getState();

            return $runs;
        };

        expect($count(true))->toBe($count(false));
    });

    it('answers its state to the closure that builds them', function (): void {
        $schema = $this->host->mapping(
            Group::make(static fn(Get $get, mixed $state): array => $get('author') === $state && $state === ['name' => 'Ada'] ? [TextInput::make('name')] : [])->statePath('author'),
            Group::make(static fn(Get $get): array => $get('author') === ['name' => 'Ada'] ? [TextInput::make('name')] : [])->statePath('editor'),
        );
        $this->host->data = ['author' => ['name' => 'Ada'], 'editor' => ['name' => 'Grace']];

        expect($schema->getState())->toBe(['author' => ['name' => 'Ada'], 'editor' => ['name' => 'Grace']]);
    });

    it('leaves what a closure of its own sets elsewhere while it finds out that they only display', function (Closure $layout): void {
        $this->host->mapping(TextInput::make('title'), $layout())->fill();

        expect($this->host->data)->toBe(['title' => 'Set']);
    })->with([
        'its default' => [fn(): Group => Group::make(static fn(): array => [DisplayOnlyComponent::make('name')])->statePath('author')->default(static function (Set $set): array {
            $set('title', 'Set');

            return ['name' => 'x'];
        })],
        'the closure that builds them' => [fn(): Group => Group::make(static function (Set $set): array {
            $set('title', 'Set');

            return [DisplayOnlyComponent::make('name')];
        })->statePath('author')],
        'one that builds those of a layout inside it' => [fn(): Group => Group::make([Group::make(static function (Set $set): array {
            $set('../title', 'Set');

            return [DisplayOnlyComponent::make('name')];
        })])->statePath('author')],
    ]);

    it('leaves a value a closure of its own replaces elsewhere as the closure left it', function (mixed $from, mixed $to): void {
        $schema = $this->host->mapping(TagsInput::make('tags'), Group::make(static function (Set $set) use ($to): array {
            $set('tags', $to);

            return [DisplayOnlyComponent::make('name')];
        })->statePath('author')->default(['name' => 'x']), TagsInput::make('author.tags'));
        $this->host->data = ['tags' => $from];
        $schema->hydrateState(applyDefaults: false);

        expect($this->host->data)->toBe(['tags' => $to]);
    })->with([
        'a shorter list' => [['a', 'b', 'c'], ['x']],
        'an empty one' => [['a', 'b'], []],
        'other keys' => [['k1' => ['a' => 1]], ['k2' => ['a' => 3]]],
        'the same keys in another order' => [['k1' => 1, 'k2' => 2], ['k2' => 2, 'k1' => 1]],
    ]);

    it('leaves what a closure of its own sets beneath a level its write started', function (): void {
        $this->host->mapping(Group::make(static function (Set $set): array {
            $set('author.name', 'Ada');

            return [DisplayOnlyComponent::make('city')];
        })->statePath('author.address')->default(['city' => 'x']))->fill();

        expect($this->host->data)->toBe(['author' => ['name' => 'Ada']]);
    });

    it('leaves a key above its path as it was once they turn out to only display', function (array $data): void {
        $this->host->data = $data;
        $this->host->mapping(Group::make(static fn(): array => [DisplayOnlyComponent::make('name')])->statePath('author.address')->default(['name' => 'x']))->fill();

        expect($this->host->data)->toBe($data);
    })->with([
        'none' => [[]],
        'null' => [['author' => null]],
        'a scalar' => [['author' => 'Ada']],
        'an array without it' => [['author' => ['name' => 'Ada']]],
        'an array with it' => [['author' => ['address' => ['city' => 'Oslo'], 'name' => 'Ada']]],
    ]);

    it('takes a clone one of its closures makes for what the clone holds', function (Closure $layout): void {
        $clone = null;
        $this->host->mapping($layout(static function (Group $component) use (&$clone): array {
            $clone = $component->getClone()->components([DisplayOnlyComponent::make('name')]);

            return [];
        }))->fill();

        expect($clone?->isStateBound())->toBeFalse();
    })->with([
        'its default' => [static fn(Closure $make): Group => Group::make([DisplayOnlyComponent::make('name')])->statePath('author')->components(static fn(): array => [])->default($make)],
        'the one that builds its children' => [static fn(Closure $make): Group => Group::make($make)->statePath('author')],
    ]);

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
