<?php

declare(strict_types=1);

use Sylament\Forms\Components\Repeater;
use Sylament\Forms\Components\Repeater\TableColumn;
use Sylament\Forms\Components\TextInput;
use Sylament\Support\Enums\Alignment;

return Repeater::make('lines')
    ->defaultItems(2)
    ->table([
        TableColumn::make('Product')
            ->markAsRequired(),
        TableColumn::make('Quantity')
            ->width('6rem')
            ->alignment(Alignment::End),
        TableColumn::make('Price'),
    ])
    ->components([
        TextInput::make('product'),
        TextInput::make('quantity'),
        TextInput::make('price'),
    ]);
