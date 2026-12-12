<?php

declare(strict_types=1);

use Sylament\Schemas\Components\Flex;
use Sylament\Schemas\Components\Text;
use Sylament\Tests\Fixtures\Schemas\Selectors as SchemasSelectors;
use Twig\Error\RuntimeError;

it('stacks its children until the breakpoint it is given, and lays them out side by side from the smallest screen without one', function (): void {
    expect($this->renderSchemaComponent(Flex::make([Text::make('Total')])->from('md')))
        ->toContainElement(SchemasSelectors::FLEX . '.sy-from-md:not(.sy-from-default)', 'Total')
        ->and($this->renderSchemaComponent(Flex::make([Text::make('Total')])))
        ->toContainElement(SchemasSelectors::FLEX . '.sy-from-default', 'Total');
});

it('refuses a breakpoint outside sm, md, lg, xl and 2xl, naming it', function (): void {
    foreach (['sm', 'md', 'lg', 'xl', '2xl'] as $breakpoint) {
        expect($this->renderSchemaComponent(Flex::make([Text::make('Total')])->from($breakpoint)))
            ->toContainElement(SchemasSelectors::FLEX . '.sy-from-' . $breakpoint, 'Total');
    }

    expect(fn() => $this->renderSchemaComponent(Flex::make([Text::make('Total')])->from('3xl')))
        ->toThrow(RuntimeError::class, 'from() takes sm, md, lg, xl or 2xl, "3xl" given.')
        ->and(fn() => $this->renderSchemaComponent(Flex::make([Text::make('Total')])->from('large')))
        ->toThrow(RuntimeError::class, '"large" given.');
});
