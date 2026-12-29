<?php

declare(strict_types=1);

use Sylament\Schemas\Components\Component;
use Sylament\Schemas\Components\Group;
use Sylament\Schemas\Schema;
use Sylament\Tests\Fixtures\Entity\Garden;
use Sylament\Tests\Fixtures\Entity\Product;
use Sylament\Tests\Fixtures\Schemas\DisplayOnlyComponent;

/*
 * The outer schema shows the garden Kew, supplied by Acme, and says its state came from the browser. Each row nests a
 * schema in it that may read the garden Eden or the state Inner instead.
 */
it('takes a state, the path it lies at and whether it came from the browser from one source', function (Closure $nest, string $shown, string $path, bool $isFromRawState, ?string $statePath): void {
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
