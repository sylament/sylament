<?php

declare(strict_types=1);

use Sylament\Tables\Contracts\InteractsWithTable;
use Sylament\Tests\Fixtures\Entity\Product;
use Sylament\Tests\Fixtures\Tables\ProductTable;
use Sylament\Tests\Fixtures\Tables\Selectors;
use Twig\Error\RuntimeError;

it('renders the table of the host the template runs in', function (): void {
    $this->seed($lamp = new Product('Lamp'));

    expect($this->createLiveComponent(ProductTable::class)->render()->crawler())
        ->toContainElement(Selectors::cell((string) $lamp->id, 'name'), 'Lamp');
});

it('refuses to render a table from a template whose host is no table host', function (): void {
    expect(fn(): string => $this::getContainer()->get('twig')->createTemplate('{{ sy_render_table() }}')->render(['this' => new stdClass()]))
        ->toThrow(RuntimeError::class, 'Component must be an instance of ' . InteractsWithTable::class);
});
