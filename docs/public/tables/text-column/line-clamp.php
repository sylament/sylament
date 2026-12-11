<?php

declare(strict_types=1);

use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->records(fn(): array => [
        [
            '__key' => '1',
            'summary' => 'Controllers, services and templates are the three '
                . 'places a Symfony application keeps its code. A controller '
                . 'reads the request and picks a response, a service holds '
                . 'the logic that does not belong to either, and a template '
                . 'turns the data into the page the user reads. Keeping the '
                . 'three apart lets you test each of them on its own, '
                . 'and this summary runs on long enough to fill several '
                . 'lines in a table of any width.',
        ],
    ])
    ->columns([
        TextColumn::make('summary')
            ->wrap()
            ->lineClamp(2),
    ]);
