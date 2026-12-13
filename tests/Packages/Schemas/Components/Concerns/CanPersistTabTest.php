<?php

declare(strict_types=1);

use Sylament\Schemas\Components\Tabs;
use Sylament\Schemas\Components\Tabs\Tab;
use Sylament\Schemas\Schema;
use Sylament\Tests\Fixtures\Schemas\Selectors;
use Twig\Error\RuntimeError;

it('has the browser remember the open tab under the id of persisted tabs, and of no others', function (): void {
    $forgotten = Selectors::TABS . ':not([data-sylament--schemas--tabs-persist-value]):not([data-sylament--schemas--tabs-persist-id-value])';

    expect($this->renderSchemaComponent(Tabs::make('Orders')->persistTab()->tabs([Tab::make('Open')])))
        ->toContainElement(Selectors::TABS . '[data-sylament--schemas--tabs-persist-value="true"][data-sylament--schemas--tabs-persist-id-value="schema.orders::data::tabs"]', 'Open')
        ->and($this->renderSchemaComponent(Tabs::make('Orders')->tabs([Tab::make('Open')])))
        ->toContainElement($forgotten, 'Open');
});

it('refuses to remember the open tab with no label, id or key to store it under, unless its host property holds the open tab', function (): void {
    $tabs = Tabs::make()->liveComponentProperty('activeTab')->persistTab()->tabs(['open' => Tab::make('Open')]);
    Schema::make()->components([$tabs])->getComponents();

    expect(fn() => $this->renderSchemaComponent(Tabs::make()->persistTab()->tabs([Tab::make('Open')])))
        ->toThrow(RuntimeError::class, 'persistTab() needs a label, an id() or a key()')
        ->and($this->renderSchemaComponent(Tabs::make()->id('settings')->persistTab()->tabs([Tab::make('Open')])))
        ->toContainElement(Selectors::TABS . '[data-sylament--schemas--tabs-persist-value="true"][data-sylament--schemas--tabs-persist-id-value="settings"]', 'Open')
        ->and($tabs->getExtraTemplateData())->toHaveKey('isTabPersisted', true);
});
