<?php

declare(strict_types=1);

use Sylament\Forms\Components\Repeater;
use Sylament\Forms\Components\Repeater\TableColumn;
use Sylament\Forms\Components\Textarea;
use Sylament\Forms\Components\TextInput;
use Sylament\Support\Enums\VerticalAlignment;

return Repeater::make('lines')
    ->defaultItems(2)
    ->table([
        TableColumn::make('Product')
            ->verticalAlignment(VerticalAlignment::Start),
        TableColumn::make('Quantity in stock')
            ->width('6rem')
            ->wrapHeader(),
        TableColumn::make('Note')
            ->hiddenHeaderLabel(),
    ])
    ->components([
        TextInput::make('product'),
        TextInput::make('quantity'),
        Textarea::make('note'),
    ]);
