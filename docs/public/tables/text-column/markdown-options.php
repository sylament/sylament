<?php

declare(strict_types=1);

use League\CommonMark\Extension\SmartPunct\SmartPunctExtension;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->records(fn(): array => [
        [
            '__key' => '1',
            'version' => '1.2.0',
            'notes' => 'Adds <b>dark mode</b> and "table filters".',
        ],
    ])
    ->columns([
        TextColumn::make('version'),
        TextColumn::make('notes')
            ->markdown()
            ->commonMarkOptions([
                'html_input' => 'escape',
            ])
            ->commonMarkExtensions([
                new SmartPunctExtension(),
            ]),
    ]);
