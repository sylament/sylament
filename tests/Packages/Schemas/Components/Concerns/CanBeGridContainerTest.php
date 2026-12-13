<?php

declare(strict_types=1);

use Sylament\Schemas\Components\Grid;
use Sylament\Schemas\Components\Section;
use Sylament\Schemas\Components\Text;

it('makes its wrapper the container its container breakpoints query when told, and not otherwise', function (): void {
    $render = fn(Grid $grid) => $this->renderSchemaComponent(Section::make('Profile')->components([$grid->components([Text::make('A'), Text::make('B')])]));

    expect($render(Grid::make(['@md' => 2])->gridContainer()))
        ->toContainElement('.sy-sc-component.sy-grid-ctn [class*="@md:sy-grid-cols"]')
        ->and($render(Grid::make(['@md' => 2])->gridContainer(false)))
        ->not->toContainElement('.sy-grid-ctn')
        ->and($render(Grid::make(['@md' => 2])))
        ->not->toContainElement('.sy-grid-ctn')
        ->toContainElement('.sy-sc-component [class*="@md:sy-grid-cols"]');
});

it('reads its condition through evaluate()', function (): void {
    expect(Grid::make()->gridContainer(fn(): bool => true)->isGridContainer())->toBeTrue()
        ->and(Grid::make()->gridContainer(fn(): bool => false)->isGridContainer())->toBeFalse()
        ->and(Grid::make()->isGridContainer())->toBeFalse();
});
