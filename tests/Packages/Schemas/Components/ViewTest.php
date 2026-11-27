<?php

declare(strict_types=1);

use Sylament\Schemas\Components\View;
use Sylament\Tests\Fixtures\Schemas\Record\Memo;

it('renders the template it is made with', function (): void {
    expect($this->renderSchemaComponent(View::make('@Fixtures/schemas/view-host-context.html.twig')->record(new Memo('Minutes'))))
        ->toContainElement('[data-template="view-host-context"] [data-variable="record"]', 'Minutes');
});

it('renders outside any schema, handed no operation and the record it is given', function (): void {
    expect($this->renderViewComponent(View::make('@Fixtures/schemas/view-host-context.html.twig')->record(new Memo('Minutes'))))
        ->toContainElement('[data-variable="operation"]', 'none')
        ->toContainElement('[data-variable="record"]', 'Minutes');
});
