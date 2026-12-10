<?php

declare(strict_types=1);

use Sylament\Forms\Components\TextInput;
use Sylament\Schemas\Components\Grid;
use Sylament\Schemas\Components\Group;

return Grid::make(2)
    ->components([
        Group::make([
            TextInput::make('first_name'),
            TextInput::make('last_name'),
        ]),
        Group::make([
            TextInput::make('email'),
            TextInput::make('phone'),
        ]),
    ]);
