<?php

declare(strict_types=1);

use Sylament\Schemas\Components\Component;
use Sylament\Schemas\Components\Group;
use Sylament\Schemas\Components\Section;
use Sylament\Schemas\Schema;
use Sylament\Tests\Fixtures\Entity\Garden;
use Sylament\Tests\Fixtures\Entity\Product;
use Sylament\Tests\Fixtures\Schemas\DisplayOnlyComponent;

/*
 * The outer schema shows the garden Kew, supplied by Acme, and says its state came from the browser. Each row nests a
 * schema in it that may read the garden Eden or the state Inner instead.
 */
it('takes a state, the path it lies at and whether it came from the browser from one source', function (Closure $nest, ?string $shown, string $path, bool $isFromRawState, ?string $statePath): void {
    $kew = new Garden('Kew');
    $kew->supplier = new Product('Acme');
    $schema = Schema::make()->statePath($statePath)->state($kew)->constantStateFromRawState()->components([
        $nest(DisplayOnlyComponent::make('name'), new Garden('Eden')),
    ]);
    $display = array_find($schema->getFlatComponents(withActions: false), static fn(Component $component): bool => $component instanceof DisplayOnlyComponent);

    expect($display->getState())->toBe($shown)
        ->and($display->getConstantStatePath())->toBe($path)
        ->and($display->isConstantStateFromRawState())->toBe($isFromRawState);
})->with([
    'the outer schema, when it is given nothing' => [static fn(DisplayOnlyComponent $display): Component => Group::make(Schema::make()->components([$display]))->statePath('supplier'), 'Acme', 'supplier.name', true],
    'the outer schema, when its closure answers none' => [static fn(DisplayOnlyComponent $display): Component => Group::make(Schema::make()->state(static fn(): ?array => null)->components([$display]))->statePath('supplier'), 'Acme', 'supplier.name', true],
    'the outer schema, when it only names the class of its record' => [static fn(DisplayOnlyComponent $display): Component => Group::make(Schema::make()->record(Product::class)->components([$display]))->statePath('supplier'), 'Acme', 'supplier.name', true],
    'its state' => [static fn(DisplayOnlyComponent $display): Component => Group::make(Schema::make()->state(['name' => 'Inner'])->components([$display]))->statePath('supplier'), 'Inner', 'name', false],
    'its state, said to come from the browser' => [static fn(DisplayOnlyComponent $display): Component => Group::make(Schema::make()->constantState(['name' => 'Inner'])->constantStateFromRawState()->components([$display]))->statePath('supplier'), 'Inner', 'name', true],
    'what its closure answers' => [static fn(DisplayOnlyComponent $display): Component => Group::make(Schema::make()->state(static fn(): array => ['name' => 'Inner'])->components([$display]))->statePath('supplier'), 'Inner', 'name', false],
    'what its closure answers, over the record around it' => [static fn(DisplayOnlyComponent $display, Garden $eden): Component => Group::make(Schema::make()->state(static fn(): array => ['name' => 'Inner'])->components([$display]))->statePath('supplier')->record($eden), 'Inner', 'name', false],
    'what its closure answers, below a path of its own' => [static fn(DisplayOnlyComponent $display): Component => Group::make(Schema::make()->statePath('supplier')->state(static fn(): array => ['name' => 'Inner'])->components([$display])), 'Inner', 'name', false],
    'its record' => [static fn(DisplayOnlyComponent $display, Garden $eden): Component => Group::make(Schema::make()->record($eden)->components([$display]))->statePath('supplier'), 'Eden', 'name', false],
    'its record, when its closure answers none' => [static fn(DisplayOnlyComponent $display, Garden $eden): Component => Group::make(Schema::make()->state(static fn(): ?array => null)->constantStateFromRawState()->record($eden)->components([$display]))->statePath('supplier'), 'Eden', 'name', false],
    'the record of the component around it' => [static fn(DisplayOnlyComponent $display, Garden $eden): Component => Group::make(Schema::make()->components([$display]))->statePath('supplier')->record($eden), 'Eden', 'name', false],
    'the record of the component around it, when its closure answers none' => [static fn(DisplayOnlyComponent $display, Garden $eden): Component => Group::make(Schema::make()->state(static fn(): ?array => null)->constantStateFromRawState()->components([$display]))->statePath('supplier')->record($eden), 'Eden', 'name', false],
    'the record of the component around it, which its own path leads into' => [static function (DisplayOnlyComponent $display, Garden $eden): Component {
        $eden->supplier = new Product('Seeds');

        return Group::make(Schema::make()->statePath('supplier')->components([$display]))->record($eden);
    }, 'Seeds', 'supplier.name', false],
    'the outer schema, when the record closure of the component around it answers none' => [static fn(DisplayOnlyComponent $display): Component => Group::make([$display])->record(static fn(): ?Garden => null), 'Kew', 'name', true],
    'the outer schema, below the path of a component that names the class of its record' => [static fn(DisplayOnlyComponent $display): Component => Group::make([$display])->statePath('supplier')->record(Product::class), 'Acme', 'supplier.name', true],
    'the outer schema, when a path leads to the component that names the class of its record' => [static fn(DisplayOnlyComponent $display): Component => Group::make([Section::make()->record(Product::class)->components([$display])])->statePath('supplier'), 'Acme', 'supplier.name', true],
    'nothing, when it names the class of its record and the outer state lies at its path' => [static fn(DisplayOnlyComponent $display): Component => Group::make(Schema::make()->record(Product::class)->components([$display])), null, 'name', false],
    'nothing, when it names the class of its record and the record around it lies at its path' => [static fn(DisplayOnlyComponent $display, Garden $eden): Component => Group::make(Schema::make()->record(Product::class)->components([$display]))->statePath('supplier')->record($eden), null, 'name', false],
    'nothing, when the component around it names the class of its record and the outer state lies at its path' => [static fn(DisplayOnlyComponent $display): Component => Group::make([$display])->record(static fn(): string => Product::class), null, 'name', false],
    'nothing, at a path inside a component that names the class of its record' => [static fn(DisplayOnlyComponent $display): Component => Group::make([Group::make([$display])->statePath('supplier')])->record(Garden::class), null, 'supplier.name', false],
    'the related record of the owner a relationship was given' => [static function (DisplayOnlyComponent $display, Garden $eden): Component {
        $eden->supplier = new Product('Seeds');

        return Group::make([$display])->relationship('supplier')->record($eden);
    }, 'Seeds', 'name', false],
    'nothing, when the owner a relationship was given has no related record' => [static fn(DisplayOnlyComponent $display, Garden $eden): Component => Group::make([$display])->relationship('supplier')->record($eden), null, 'supplier.name', false],
    'nothing, when a relationship was given the class of its owner' => [static fn(DisplayOnlyComponent $display): Component => Group::make([$display])->relationship('supplier')->record(Garden::class), null, 'supplier.name', false],
])->with([
    'without a state path' => [null],
    'below one' => ['data'],
]);

it('shows its record when the closure of a root schema answers no state', function (): void {
    $schema = Schema::make()->statePath('data')->record(new Garden('Kew'))->state(static fn(): ?array => null)->constantStateFromRawState()->components([$display = DisplayOnlyComponent::make('name')]);

    expect($this->renderViewComponent($schema))->toContainElement("[data-display='name']", 'Kew')
        ->and($display->isConstantStateFromRawState())->toBeFalse();
});

it('answers that a state a component was given itself never came from the browser', function (): void {
    Schema::make()->state(['name' => 'Kew'])->constantStateFromRawState()->components([
        $given = DisplayOnlyComponent::make('name')->constantState('Eden'),
        $read = DisplayOnlyComponent::make('name'),
    ])->getComponents();

    expect($given->isConstantStateFromRawState())->toBeFalse()
        ->and($read->isConstantStateFromRawState())->toBeTrue();
});

it('refuses a closure that asks, itself or through a component, for the state it computes, naming the closure', function (Closure $ask): void {
    $schema = Schema::make()->key('page');
    $schema->state(static fn(): array => ['name' => $ask($schema)])->components([
        $display = DisplayOnlyComponent::make('name'),
        DisplayOnlyComponent::make('other'),
    ])->getComponents();

    expect(fn(): mixed => $display->getState())->toThrow(LogicException::class, 'The state() closure of the schema [page]')
        ->and($schema->state(['name' => 'Kew'])->getConstantState())->toBe(['name' => 'Kew'])
        ->and($display->getState())->toBe('Kew');
})->with([
    'itself' => [static fn(Schema $schema): mixed => $schema->getConstantState()],
    'through the component being read' => [static fn(Schema $schema): mixed => $schema->getComponents()[0]->getState()],
    'through another component' => [static fn(Schema $schema): mixed => $schema->getComponents()[1]->getState()],
]);

it('reads a clone taken while its closure runs', function (): void {
    $clone = null;
    $schema = Schema::make();
    $schema->state(static function () use ($schema, &$clone): array {
        $clone ??= $schema->getClone();

        return ['name' => 'Kew'];
    })->components([$display = DisplayOnlyComponent::make('name')])->getComponents();

    expect($display->getState())->toBe('Kew')
        ->and($clone->getComponents()[0]->getState())->toBe('Kew');
});
