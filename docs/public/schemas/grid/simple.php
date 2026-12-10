<?php

declare(strict_types=1);

use Sylament\Forms\Components\TextInput;
use Sylament\Schemas\Components\Grid;

return Grid::make(3)
    ->components([
        TextInput::make('city'),
        TextInput::make('region'),
        TextInput::make('postcode'),
    ]);
