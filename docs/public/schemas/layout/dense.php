<?php

declare(strict_types=1);

use Sylament\Forms\Components\TextInput;
use Sylament\Schemas\Components\Grid;

return Grid::make(2)
    ->dense()
    ->components([
        TextInput::make('first_name'),
        TextInput::make('last_name'),
        TextInput::make('email'),
        TextInput::make('company'),
    ]);
