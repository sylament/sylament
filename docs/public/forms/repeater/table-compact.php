<?php

declare(strict_types=1);

use Sylament\Forms\Components\Repeater;
use Sylament\Forms\Components\Repeater\TableColumn;
use Sylament\Forms\Components\TextInput;

return Repeater::make('lines')
    ->defaultItems(2)
    ->compact()
    ->table([
        TableColumn::make('Product'),
        TableColumn::make('Quantity'),
    ])
    ->components([
        TextInput::make('product'),
        TextInput::make('quantity'),
    ]);
