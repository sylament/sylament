<?php

declare(strict_types=1);

use Sylament\Schemas\Components\Text;
use Sylament\Schemas\Schema;

describe('entryWrapperView', function (): void {
    it("answers the wrapper a component names over its schema's, its schema's when it names none, and the entry wrapper when neither does", function (): void {
        [$own, $inherited] = Schema::make()->entryWrapperView('Schemas:SchemaWrapper')->components([
            Text::make('own')->entryWrapperView(static fn(): string => 'Schemas:OwnWrapper'),
            Text::make('inherited'),
        ])->getComponents();
        [$neither] = Schema::make()->components([Text::make('neither')])->getComponents();

        expect([$own->getEntryWrapperView(), $inherited->getEntryWrapperView(), $neither->getEntryWrapperView()])
            ->toBe(['Schemas:OwnWrapper', 'Schemas:SchemaWrapper', 'SylamentInfolists:EntryWrapper']);
    });
});
