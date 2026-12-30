<?php

declare(strict_types=1);

use Doctrine\Common\Collections\ArrayCollection;
use Sylament\Forms\Components\TextInput;
use Sylament\Schemas\Components\Component;
use Sylament\Schemas\Components\Group;
use Sylament\Schemas\Components\Section;
use Sylament\Schemas\Schema;
use Sylament\Schemas\State\Get;
use Sylament\Tests\Fixtures\Entity\Garden;
use Sylament\Tests\Fixtures\Entity\Product;
use Sylament\Tests\Fixtures\Schemas\DisplayOnlyComponent;
use Sylament\Tests\Fixtures\Schemas\Record\ManuscriptWriter;
use Sylament\Tests\Fixtures\Schemas\Record\Posting;

describe('what a component shows', function (): void {
    it('is the value at its path in what its schema was given, below a state path or not', function (Closure $give, string $path, ?string $statePath): void {
        $schema = $give(Schema::make()->statePath($statePath)->components([DisplayOnlyComponent::make($path)]));

        expect($this->renderViewComponent($schema))->toContainElement("[data-display='{$path}']", 'Ada');
    })->with([
        'an entity as its record' => [static function (Schema $schema): Schema {
            $garden = new Garden('Kew');
            $garden->supplier = new Product('Ada');

            return $schema->record($garden);
        }, 'supplier.name'],
        'a plain object as its record' => [static fn(Schema $schema): Schema => $schema->record(new Posting(new ManuscriptWriter('Ada'))), 'author.name'],
        'a closure that answers its record' => [static fn(Schema $schema): Schema => $schema->record(static fn(): Posting => new Posting(new ManuscriptWriter('Ada'))), 'author.name'],
        'an array as its record' => [static fn(Schema $schema): Schema => $schema->record(['author' => ['name' => 'Ada']]), 'author.name'],
        'an object as its state' => [static fn(Schema $schema): Schema => $schema->state(new Posting(new ManuscriptWriter('Ada'))), 'author.name'],
        'an array as its state' => [static fn(Schema $schema): Schema => $schema->state(['author' => ['name' => 'Ada']]), 'author.name'],
        'a closure that answers its state' => [static fn(Schema $schema): Schema => $schema->state(static fn(): array => ['author' => ['name' => 'Ada']]), 'author.name'],
        'a state beside a record' => [static fn(Schema $schema): Schema => $schema->record(new Posting(new ManuscriptWriter('Bo')))->state(['author' => ['name' => 'Ada']]), 'author.name'],
    ])->with([
        'without a state path' => [null],
        'below one' => ['data'],
    ]);

    it('is read through the layouts around it', function (Closure $layout, ?string $shown, ?string $statePath): void {
        $garden = new Garden('Kew');
        $garden->supplier = new Product('Acme');
        $schema = Schema::make()->statePath($statePath)->record($garden)->components([$layout()]);
        $display = array_find($schema->getFlatComponents(withActions: false), static fn(Component $component): bool => $component instanceof DisplayOnlyComponent);

        expect($display->getState())->toBe($shown);
    })->with([
        'a layout without a path' => [static fn(): Component => Section::make()->components([DisplayOnlyComponent::make('supplier.name')]), 'Acme'],
        'a layout with a path' => [static fn(): Component => Group::make([DisplayOnlyComponent::make('name')])->statePath('supplier'), 'Acme'],
        'a relationship' => [static fn(): Component => Section::make()->relationship('supplier')->components([DisplayOnlyComponent::make('name')]), 'Acme'],
        'a layout with a record of its own' => [static fn(): Component => Group::make([DisplayOnlyComponent::make('name')])->record(new Garden('Eden')), 'Eden'],
        'a layout with a path and a record of its own' => [static fn(): Component => Group::make([Section::make()->components([DisplayOnlyComponent::make('name')])])->statePath('supplier')->record(new Garden('Eden')), 'Eden'],
        'a layout whose record closure answers none' => [static fn(): Component => Group::make([DisplayOnlyComponent::make('name')])->statePath('supplier')->record(static fn(): ?Garden => null), 'Acme'],
        'a slot of a layout with a path' => [static fn(): Component => Section::make()->statePath('supplier')->footer([DisplayOnlyComponent::make('name')]), 'Acme'],
        'the content of a field, which its path runs through' => [static fn(): Component => TextInput::make('name')->belowContent(DisplayOnlyComponent::make('supplier.name')), null],
    ])->with([
        'without a state path' => [null],
        'below one' => ['data'],
    ]);

    it('is nothing inside a relationship the record has no related record for, whose own fields of that name it never shows', function (): void {
        $schema = Schema::make()->statePath('data')->record(new Garden('Kew'))->components([
            Section::make()->relationship('supplier')->components([$display = DisplayOnlyComponent::make('name')]),
        ]);
        $schema->getFlatComponents();

        expect($display->getState())->toBeNull()
            ->and($display->getConstantStateRelatedRecords())->toBe([]);
    });

    it('is nothing where its schema was given nothing, and where its path leads to nothing', function (Schema $schema, string $path): void {
        $schema->components([$display = DisplayOnlyComponent::make($path)])->getComponents();

        expect($display->getState())->toBeNull()
            ->and($display->getConstantStateRelatedRecords())->toBe([]);
    })->with([
        'nothing given' => [fn(): Schema => Schema::make(), 'author.name'],
        'nothing given, below a state path' => [fn(): Schema => Schema::make()->statePath('data'), 'author.name'],
        'no related record' => [fn(): Schema => Schema::make()->record(new Posting()), 'author.name'],
        'a misspelled path' => [fn(): Schema => Schema::make()->record(new Posting()), 'nope.deep'],
        'an empty collection' => [fn(): Schema => Schema::make()->record(new Posting()), 'comments.title'],
        'a blank value of the record' => [fn(): Schema => Schema::make()->record(new Posting()), 'title'],
    ]);

    it('is all its schema was given when it has no path', function (?string $statePath): void {
        Schema::make()->statePath($statePath)->record($posting = new Posting())->components([
            Section::make()->components([$display = DisplayOnlyComponent::make('all')->statePath(null)]),
        ])->getFlatComponents();

        expect($display->getState())->toBe($posting);
    })->with([
        'without a state path' => [null],
        'below one' => ['data'],
    ]);

    it('is its own state first, a value or what a closure answers from the record', function (Closure $give): void {
        $schema = Schema::make()->record(new Posting(new ManuscriptWriter('Ada'), 'Dune'))->components([$give(DisplayOnlyComponent::make('title'))]);

        expect($this->renderViewComponent($schema))->toContainElement("[data-display='title']", 'By Ada');
    })->with([
        'a value' => [static fn(DisplayOnlyComponent $display): DisplayOnlyComponent => $display->constantState('By Ada')],
        'a closure' => [static fn(DisplayOnlyComponent $display): DisplayOnlyComponent => $display->getConstantStateUsing(static fn(Posting $record): string => 'By ' . $record->author?->getName())],
        'a closure that reads the raw state, which it has none of' => [static fn(DisplayOnlyComponent $display): DisplayOnlyComponent => $display->constantState(static fn(mixed $rawState): string => $rawState === null ? 'By Ada' : 'Raw')],
    ]);

    it('is read anew each time, so a changed record shows at once, and runs a closure once per read', function (Closure $give): void {
        $posting = new Posting(title: 'Dune');
        $runs = 0;
        [$schema, $display] = $give(Schema::make()->statePath('data'), DisplayOnlyComponent::make('title'), static function () use ($posting, &$runs): array {
            $runs++;

            return ['title' => $posting->title];
        });
        $schema->getFlatComponents();

        expect($display->getState())->toBe('Dune')
            ->and($runs)->toBe(1);

        $posting->title = 'Emma';

        expect($display->getState())->toBe('Emma')
            ->and($runs)->toBe(2);
    })->with([
        'the state of its schema' => [static fn(Schema $schema, DisplayOnlyComponent $display, Closure $state): array => [$schema->state($state)->components([$display]), $display]],
        'the state of a schema further out' => [static fn(Schema $schema, DisplayOnlyComponent $display, Closure $state): array => [$schema->state($state)->components([Section::make()->components([Group::make([$display])])]), $display]],
        'the state of a nested schema that has a record too' => [static fn(Schema $schema, DisplayOnlyComponent $display, Closure $state): array => [$schema->components([Group::make(Schema::make()->state($state)->record(new Posting(title: 'Persuasion'))->components([$display]))->statePath('page')]), $display]],
        'its own state' => [static fn(Schema $schema, DisplayOnlyComponent $display, Closure $state): array => [$schema->components([$display->constantState(static fn(): string => $state()['title'])]), $display]],
    ]);

    it('is refused when it was moved to a schema its path does not lie below', function (): void {
        $display = DisplayOnlyComponent::make('title');
        Schema::make()->statePath('data')->record(new Posting(title: 'Dune'))->components([$display])->getComponents();

        expect($display->getState())->toBe('Dune');

        Schema::make()->statePath('page')->record(new Posting(title: 'Emma'))->components([$display])->getComponents();

        expect(fn(): mixed => $display->getState())->toThrow(LogicException::class, 'does not lie below the path [page]');
    });
});

describe('lists and blanks', function (): void {
    it('splits a string into items by its separator, and a blank one into none', function (string $title, mixed $shown): void {
        Schema::make()->record(new Posting(title: $title))->components([$display = DisplayOnlyComponent::make('title')->separator(',')])->getComponents();

        expect($display->getState())->toBe($shown);
    })->with([
        'two parts' => ['a,b', ['a', 'b']],
        'one part' => ['a', ['a']],
        'a blank' => [' ', null],
    ]);

    it('drops the repeats of a path across a collection when asked, and keeps those of a list the record itself holds', function (): void {
        $posting = new Posting();
        $posting->meta = ['tags' => ['a', 'a', 'b']];
        $posting->addComment(new Posting(title: 'a'))->addComment(new Posting(title: 'a'))->addComment(new Posting(title: ''))->addComment(new Posting(title: 'b'));
        Schema::make()->record($posting)->components([
            $all = DisplayOnlyComponent::make('comments.title'),
            $distinct = DisplayOnlyComponent::make('comments.title')->distinctList(),
            $held = DisplayOnlyComponent::make('meta.tags')->distinctList(),
        ])->getComponents();

        expect($all->getState())->toBe(['a', 'a', 'b'])
            ->and($distinct->getState())->toBe(['a', 'b'])
            ->and($held->getState())->toBe(['a', 'a', 'b']);
    });

    it('shows its default in place of a blank', function (Closure $give): void {
        $schema = Schema::make()->record(new Posting(new ManuscriptWriter('')))->components([$give()->default('None')]);

        expect($this->renderViewComponent($schema))->toContainElement('[data-display]', 'None');
    })->with([
        'a blank value' => [static fn(): DisplayOnlyComponent => DisplayOnlyComponent::make('author.name')],
        'a path that leads to nothing' => [static fn(): DisplayOnlyComponent => DisplayOnlyComponent::make('parent.title')],
        'an empty collection' => [static fn(): DisplayOnlyComponent => DisplayOnlyComponent::make('comments.title')],
        'a blank string with a separator' => [static fn(): DisplayOnlyComponent => DisplayOnlyComponent::make('title')->separator(',')],
        'a blank state of its own' => [static fn(): DisplayOnlyComponent => DisplayOnlyComponent::make('title')->constantState([])],
    ]);
});

describe('a state that can be walked once', function (): void {
    it('is an array, under its own keys while each names one item', function (Closure $walk, array $shown): void {
        Schema::make()->components([$display = DisplayOnlyComponent::make('labels')->constantState($walk)])->getComponents();

        expect($display->getState())->toBe($shown)
            ->and($display->getConstantStateRelatedRecords())->toBe(array_fill(0, count($shown), null));
    })->with([
        'keys that differ' => [static function (): Generator {
            yield 'top' => 'a';
            yield 'bottom' => 'b';
        }, ['top' => 'a', 'bottom' => 'b']],
        'keys that repeat' => [static function (): Generator {
            yield from ['a', 'b'];
            yield from ['c'];
        }, ['a', 'b', 'c']],
        'keys no array takes' => [static function (): Generator {
            yield new stdClass() => 'a';
            yield 1.5 => 'b';
        }, ['a', 'b']],
    ]);

    it('gives way to the default when it holds nothing', function (): void {
        Schema::make()->components([$display = DisplayOnlyComponent::make('labels')->constantState(static fn(): Generator => yield from [])->default('None')])->getComponents();

        expect($display->getState())->toBe('None');
    });
});

describe('the related records of its items', function (): void {
    it('are one per item, the record each was read off', function (Closure $give): void {
        $ada = new ManuscriptWriter('Ada', 'a,d,a');
        $posting = new Posting($ada, 'x,y');
        $posting->meta = ['tags' => ['k' => 'a', 'l' => 'b']];
        $posting->parent = new Posting(new ManuscriptWriter(''));
        $parent = $posting->parent;
        $parent->meta = ['tags' => ['a', 'b']];
        $posting->addComment($first = new Posting(title: 'One'))->addComment(new Posting(title: ''))->addComment($third = new Posting(title: 'One'))->addComment($fourth = new Posting(title: 'Two'));
        [$display, $state, $relatedRecords] = $give($posting, $ada, $parent, $first, $third, $fourth);
        Schema::make()->statePath('data')->record($posting)->components([$display])->getComponents();

        // Asked first, so nothing the state read left behind can answer for it.
        expect($display->getConstantStateRelatedRecords())->toBe($relatedRecords)
            ->and($display->getState())->toBe($state)
            ->and($display->getConstantStateRelatedRecords())->toBe($relatedRecords);
    })->with([
        'a value of the record itself' => [static fn(): array => [DisplayOnlyComponent::make('title'), 'x,y', [null]]],
        'a value of a related record' => [static fn(Posting $posting, ManuscriptWriter $ada): array => [DisplayOnlyComponent::make('author.name'), 'Ada', [$ada]]],
        'a blank value of a related record, which keeps it' => [static fn(Posting $posting, ManuscriptWriter $ada, Posting $parent): array => [DisplayOnlyComponent::make('parent.title'), null, [$parent]]],
        'a list across a collection' => [static fn(Posting $posting, ManuscriptWriter $ada, Posting $parent, Posting $first, Posting $third, Posting $fourth): array => [DisplayOnlyComponent::make('comments.title'), ['One', 'One', 'Two'], [$first, $third, $fourth]]],
        'a list across a collection without its repeats' => [static fn(Posting $posting, ManuscriptWriter $ada, Posting $parent, Posting $first, Posting $third, Posting $fourth): array => [DisplayOnlyComponent::make('comments.title')->distinctList(), ['One', 'Two'], [$first, $fourth]]],
        'a list the record itself holds' => [static fn(): array => [DisplayOnlyComponent::make('meta.tags'), ['k' => 'a', 'l' => 'b'], [null, null]]],
        'a list a related record holds' => [static fn(Posting $posting, ManuscriptWriter $ada, Posting $parent): array => [DisplayOnlyComponent::make('parent.meta.tags'), ['a', 'b'], [$parent, $parent]]],
        'the parts of a string of the record itself' => [static fn(): array => [DisplayOnlyComponent::make('title')->separator(), ['x', 'y'], [null, null]]],
        'the parts of a string of a related record' => [static fn(Posting $posting, ManuscriptWriter $ada): array => [DisplayOnlyComponent::make('author.handle')->separator(), ['a', 'd', 'a'], [$ada, $ada, $ada]]],
        'a state of its own' => [static fn(): array => [DisplayOnlyComponent::make('author.name')->constantState('Bo'), 'Bo', [null]]],
        'a list as a state of its own' => [static fn(): array => [DisplayOnlyComponent::make('author.name')->constantState(['Bo', 'Cy']), ['Bo', 'Cy'], [null, null]]],
        'a collection as a state of its own' => [static function (): array {
            $collection = new ArrayCollection(['Bo', 'Cy']);

            return [DisplayOnlyComponent::make('author.name')->constantState($collection), $collection, [null, null]];
        }],
        'a default' => [static fn(): array => [DisplayOnlyComponent::make('parent.title')->default('None'), 'None', [null]]],
        'a list as a default' => [static fn(): array => [DisplayOnlyComponent::make('parent.comments.title')->default(['a', 'b']), ['a', 'b'], [null, null]]],
    ]);

    it('are those of the record in hand, whichever was read before', function (): void {
        $schema = Schema::make()->record(new Posting($ada = new ManuscriptWriter('Ada')))->components([$display = DisplayOnlyComponent::make('author.name')]);
        $schema->getComponents();

        expect($display->getState())->toBe('Ada')
            ->and($display->getConstantStateRelatedRecords())->toBe([$ada]);

        $schema->record(new Posting($bo = new ManuscriptWriter('Bo')));

        expect($display->getConstantStateRelatedRecords())->toBe([$bo]);
    });
});

describe('a closure that asks for the value it computes', function (): void {
    it('is refused, naming the component, which can be read again afterwards', function (Closure $declare): void {
        Schema::make()->record(new Posting(title: 'a,b'))->components([$display = $declare(DisplayOnlyComponent::make('title'))])->getComponents();

        expect(fn(): mixed => $display->getState())->toThrow(LogicException::class, DisplayOnlyComponent::class . ' [')
            ->and($display->separator(null)->distinctList(false)->default(null)->constantState('Dune')->getState())->toBe('Dune');
    })->with([
        'its state' => [static fn(DisplayOnlyComponent $display): DisplayOnlyComponent => $display->constantState(static fn(mixed $state): mixed => $state)],
        'its state, through its path' => [static fn(DisplayOnlyComponent $display): DisplayOnlyComponent => $display->constantState(static fn(Get $get): mixed => $get('title'))],
        'its default' => [static fn(DisplayOnlyComponent $display): DisplayOnlyComponent => $display->constantState('')->default(static fn(mixed $state): mixed => $state)],
        'its separator' => [static fn(DisplayOnlyComponent $display): DisplayOnlyComponent => $display->separator(static fn(mixed $state): string => ',')],
        'its choice to drop repeats' => [static fn(DisplayOnlyComponent $display): DisplayOnlyComponent => $display->statePath('comments')->distinctList(static fn(mixed $state): bool => true)],
    ]);

    it('leaves a clone that was taken meanwhile to be read', function (): void {
        $clone = null;
        Schema::make()->record(new Posting(title: 'Dune'))->components([$display = DisplayOnlyComponent::make('title')->constantState(static function (Component $component) use (&$clone): string {
            $clone ??= $component->getClone();

            return 'By Ada';
        })])->getComponents();

        expect($display->getState())->toBe('By Ada')
            ->and($clone->getState())->toBe('By Ada');
    });

    it('reads the state of a form field in its default, as the bag holds it before the fill', function (): void {
        $host = $this->validatingRecordMappingHost();
        $host->data = ['title' => 'Kept'];
        $host->mapping(TextInput::make('title')->default(static fn(mixed $state): string => "{$state} on"))->fill();

        expect($host->data)->toBe(['title' => 'Kept on']);
    });
});
