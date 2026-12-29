<?php

declare(strict_types=1);

use Sylament\Schemas\Components\Group;
use Sylament\Schemas\Components\Text;
use Sylament\Schemas\Schema;

describe('entryWrapperView', function (): void {
    it('hands the wrapper a schema names, or the one its parent component names, to the components nested in it, one level up only', function (): void {
        [$group] = Schema::make()->components([
            Group::make([Text::make('direct'), Group::make([Text::make('deeper')])])->entryWrapperView('Schemas:GroupWrapper'),
        ])->getComponents();
        [$direct, $nested] = $group->getChildSchema()->getComponents();
        [$deeper] = $nested->getChildSchema()->getComponents();
        [$named] = Group::make(Schema::make()->entryWrapperView('Schemas:SchemaWrapper')->components([Text::make('named')]))
            ->getChildSchema()
            ->getComponents();

        expect([$named->getEntryWrapperView(), $direct->getEntryWrapperView(), $deeper->getEntryWrapperView()])
            ->toBe(['Schemas:SchemaWrapper', 'Schemas:GroupWrapper', 'SylamentInfolists:EntryWrapper']);
    });
});
