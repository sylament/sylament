<?php

declare(strict_types=1);

use Sylament\Forms\Components\KeyValue;
use Sylament\Forms\Components\Repeater;
use Sylament\Forms\Components\TextInput;
use Sylament\Schemas\Components\Group;
use Sylament\Schemas\Components\Section;
use Sylament\Schemas\Exceptions\ValidationException;
use Sylament\Tests\Fixtures\Actions\SchemaDeclarationHost;
use Sylament\Tests\Fixtures\Forms\FileUploadFixtures;
use Sylament\Tests\Fixtures\Forms\SavingUploadForm;
use Sylament\Tests\Fixtures\Schemas\DisplayOnlyComponent;
use Sylament\Tests\Fixtures\Schemas\HookLog;
use Sylament\Tests\Fixtures\Schemas\NoteForm;
use Sylament\Tests\Fixtures\Schemas\ProfileForm;
use Sylament\Tests\Fixtures\Schemas\Record\CatalogueCard;

describe('fill', function (): void {
    it('fills its fields from an array, runs each hydrated hook after those of the fields inside it, and writes null where the array says nothing', function (): void {
        $tester = $this->createLiveComponent(ProfileForm::class)
            ->call('fillProfile')
            ->assertFormSet(['author' => ['name' => 'Ada'], 'greeting' => 'Hello Ada', 'stamp' => 'draft', 'draft' => 'kept']);

        expect($tester->component()->data)->toHaveKey('subject')
            ->and($tester->component()->data['subject'])->toBeNull();
    });

    it('fills a group whose state holds nothing, as a record without the related one leaves it', function (): void {
        $this->createLiveComponent(ProfileForm::class)
            ->call('fillWithoutAuthor')
            ->assertFormSet(['author' => ['name' => ''], 'greeting' => 'Hello ']);
    });

    it('fills its fields from the properties of an object', function (): void {
        $this->createLiveComponent(ProfileForm::class)
            ->call('fillFromMemo')
            ->assertFormSet(['subject' => 'Minutes']);
    });
});

describe('state path', function (): void {
    it('binds its state under the path it was given last, even once it has answered the earlier one', function (): void {
        $host = new NoteForm();
        $schema = $host->makeSchema()->statePath('data.draft')->components([TextInput::make('code')]);

        expect($schema->getStatePath())->toBe('data.draft');

        $schema->statePath('data')->fill(['code' => 'X1']);

        expect($host->data)->toBe(['code' => 'X1']);
    });
});

describe('getState', function (): void {
    it('validates before it answers, a field inside a group whose state holds nothing included, running no hook that commits the state of an invalid form', function (): void {
        $this->createLiveComponent(ProfileForm::class)
            ->fillForm(['author' => null])
            ->call('takeState')
            ->assertHasFormErrors(['author.name'])
            ->assertFormSet(['stamp' => null]);

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe([]);
    });

    it('answers the saved state once its fields have committed it, and hands the same state to the validated callback', function (): void {
        $this->createLiveComponent(ProfileForm::class)
            ->call('fillProfile')
            ->call('takeState');

        $state = '{"author":{"name":"Ada"},"greeting":"Hello Ada","subject":null,"stamp":"committed"}';

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe(["validated: {$state}", "state: {$state}"]);
    });

    it('keeps only the keys its fields declare, so a value the browser writes under any other key never reaches the saved state', function (): void {
        $this->createLiveComponent(SavingUploadForm::class)
            ->set('data.role', 'admin')
            ->set('data.nested', ['is_admin' => true])
            ->call('save');

        $log = $this::getContainer()->get(HookLog::class);
        $state = FileUploadFixtures::savedState($log);

        expect($state)->not->toHaveKeys(['role', 'nested']);
    });

    it('keeps only the keys its fields declare in the data of a mounted action', function (): void {
        $this->createLiveComponent(SchemaDeclarationHost::class)
            ->mountAction('listed')
            ->set('mountedActionsData.0.title', 'Dune')
            ->set('mountedActionsData.0.is_admin', true)
            ->call('callMountedAction', ['arguments' => []]);

        expect($this::getContainer()->get(HookLog::class)->hooks)->toBe(['listed: {"title":"Dune"}']);
    });

    it("keeps the whole value beneath a field it declares, a key-value pair and a repeater item's extra key included", function (): void {
        $host = $this->validatingRecordMappingHost();
        $schema = $host->mapping(
            TextInput::make('feedback'),
            KeyValue::make('meta'),
            Repeater::make('items')->components([TextInput::make('name')]),
        );
        $host->data = [
            'feedback' => 'Great',
            'role' => 'admin',
            'meta' => ['color' => 'red', 'size' => 'L'],
            'items' => ['first' => ['name' => 'Ada', 'extra' => 'kept']],
        ];

        expect($schema->getState())->toBe([
            'feedback' => 'Great',
            'meta' => ['color' => 'red', 'size' => 'L'],
            'items' => [['name' => 'Ada', 'extra' => 'kept']],
        ]);
    });
});

describe('getState of a value the browser sends in place of an array', function (): void {
    it('drops one that stands where the fields of a component without a saved path are', function (Closure $component): void {
        $host = $this->validatingRecordMappingHost();
        $schema = $host->mapping(TextInput::make('title'), $component());
        $host->data = ['title' => 'Dune', 'author' => 'Forged'];

        expect($schema->getState())->not->toContain('Forged')
            ->toHaveKey('title', 'Dune');
    })->with([
        'an unsaved display around a field' => [fn(): DisplayOnlyComponent => DisplayOnlyComponent::make('author')->dehydrated(false)->components([TextInput::make('name')])],
        'an unsaved layout around a field with a dotted path' => [fn(): Section => Section::make()->dehydrated(false)->components([TextInput::make('author.name')])],
        'an unsaved field in a layout with the path' => [fn(): Group => Group::make([TextInput::make('name')->dehydrated(false)])->statePath('author')],
    ]);

    it('keeps a null there, as a record without the related one leaves it', function (): void {
        $host = $this->validatingRecordMappingHost();
        $schema = $host->mapping(Group::make([TextInput::make('name')->dehydrated(false)])->statePath('author'));
        $host->data = ['author' => null];

        expect($schema->getState())->toBe(['author' => null]);
    });
});

describe('getState of a disabled root schema', function (): void {
    it('answers nothing, still validates first, and hands nothing to the validated callback', function (): void {
        $host = $this->validatingRecordMappingHost();
        $schema = $host->mapping(TextInput::make('title')->required())->disabled();
        $host->data = ['title' => 'Kept'];
        $handed = null;

        expect($schema->getState(afterValidate: static function (array $state) use (&$handed): void {
            $handed = $state;
        }))->toBe([])
            ->and($handed)->toBe([]);

        $host->data = ['title' => ''];

        expect(static fn(): array => $schema->getState())->toThrow(ValidationException::class);
    });
});

describe('getStateSnapshot', function (): void {
    it('keeps the keys no field declares, which a repeater reads its items from', function (): void {
        $host = $this->validatingRecordMappingHost();
        $schema = $host->mapping(TextInput::make('feedback'));
        $host->data = ['feedback' => 'Great', 'role' => 'admin'];

        expect($schema->getStateSnapshot())->toBe(['feedback' => 'Great', 'role' => 'admin']);
    });

    it('answers the saved state without validating it or running the hooks that commit it', function (): void {
        $this->createLiveComponent(ProfileForm::class)
            ->call('fillProfile')
            ->fillForm(['author' => ['name' => '']])
            ->call('takeSnapshot')
            ->assertHasNoFormErrors()
            ->assertFormSet(['stamp' => 'draft']);

        expect($this::getContainer()->get(HookLog::class)->hooks)
            ->toBe(['snapshot: {"author":{"name":null},"stamp":"draft","greeting":"Hello Ada","subject":null}']);
    });
});

describe('a component that only displays', function (): void {
    it('keeps no value of an unsaved field of its path in the saved state', function (Closure $display): void {
        $card = new CatalogueCard();
        $card->title = 'Dune';
        $host = $this->validatingRecordMappingHost();
        $schema = $host->mapping(TextInput::make('title')->dehydrated(false), $display())->record($card);
        $schema->fill($card);
        $host->data['title'] = 'Forged';

        expect($schema->getState())->toBe([])
            ->and($schema->getStateSnapshot())->toBe([])
            ->and($schema->getData()->title)->toBe('Dune');
    })->with([
        'a display' => [fn(): DisplayOnlyComponent => DisplayOnlyComponent::make('title')],
        'a layout that holds only displays' => [fn(): Group => Group::make([DisplayOnlyComponent::make('main')])->statePath('title')],
    ]);

    it('keeps no value of an unsaved field of its path in the state of a schema nothing has walked yet', function (Closure $display): void {
        $host = $this->validatingRecordMappingHost();
        $schema = $host->mapping(TextInput::make('title')->dehydrated(false), $display());
        $host->data = ['title' => 'Forged'];

        expect($schema->getStateSnapshot())->toBe([]);
    })->with([
        'a layout whose children a closure builds' => [fn(): Group => Group::make(static fn(): array => [DisplayOnlyComponent::make('main')])->statePath('title')],
        'one that holds a hidden layout of its kind' => [fn(): Group => Group::make([
            DisplayOnlyComponent::make('main'),
            Group::make(static fn(): array => [DisplayOnlyComponent::make('sub')])->hidden(),
        ])->statePath('title')],
    ]);

    it('keeps no value of an unsaved field of its path in the state of a repeater item added since the schema was walked', function (): void {
        $host = $this->validatingRecordMappingHost();
        $schema = $host->mapping(Repeater::make('books')->components([
            TextInput::make('title')->dehydrated(false),
            Group::make(static fn(): array => [DisplayOnlyComponent::make('main')])->statePath('title'),
        ]));
        $host->data = ['books' => ['a' => ['title' => 'Forged']]];
        $schema->getFlatComponents();
        $host->data['books']['b'] = ['title' => 'Forged'];

        expect($schema->getStateSnapshot())->toBe(['books' => [[], []]]);
    });

    it('adds no key to the state of a schema nothing has walked yet', function (): void {
        $host = $this->validatingRecordMappingHost();
        $schema = $host->mapping(TextInput::make('title'), Group::make([
            DisplayOnlyComponent::make('main'),
            Group::make(static fn(): array => [DisplayOnlyComponent::make('sub')])->hidden(),
        ])->statePath('author'));
        $host->data = ['title' => 'Dune'];

        expect($schema->getStateSnapshot())->toBe(['title' => 'Dune']);
    });

    it('leaves a field beneath the path of an unsaved layout of its kind in the state of a schema nothing has walked yet', function (Closure $layout): void {
        $host = $this->validatingRecordMappingHost();
        $schema = $host->mapping($layout()->statePath('meta')->hidden(), TextInput::make('meta.title'));
        $host->data = ['meta' => ['title' => 'Typed']];

        expect($schema->getStateSnapshot())->toBe(['meta' => ['title' => 'Typed']]);
    })->with([
        'one whose children a closure builds' => [fn(): Group => Group::make(static fn(): array => [DisplayOnlyComponent::make('isbn')])],
        'one that holds such a layout, whose closure reads its state' => [fn(): Group => Group::make([Group::make(static fn(mixed $state): array => [DisplayOnlyComponent::make('isbn')])->statePath('sub')])],
        'one that holds one in a slot' => [fn(): Section => Section::make()->footer([Group::make(static fn(mixed $state): array => [DisplayOnlyComponent::make('isbn')])])],
    ]);

    it('changes nothing a field of its path validates and saves, whichever state hooks it declares', function (): void {
        $host = $this->validatingRecordMappingHost();
        $schema = $host->mapping(
            TextInput::make('title')->maxLength(5),
            DisplayOnlyComponent::make('title')
                ->formatStateUsing(static fn(): string => 'Formatted')
                ->beforeStateDehydrated(static fn(): null => null, shouldUpdateValidatedStateAfter: true)
                ->dehydrateStateUsing(static fn(): string => 'Dehydrated')
                ->mutateDehydratedStateUsing(static fn(): string => 'Mutated')
                ->mutateStateForValidationUsing(static fn(): string => 'Longer than five'),
        );
        $schema->fill(['title' => 'Dune']);

        expect($host->data)->toBe(['title' => 'Dune'])
            ->and($schema->getState())->toBe(['title' => 'Dune']);
    });
});
