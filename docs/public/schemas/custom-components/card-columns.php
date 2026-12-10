<?php

declare(strict_types=1);

use App\Sylament\Schemas\Components\Card;
use Sylament\Forms\Components\TextInput;

return Card::make()
    ->components([
        TextInput::make('first_name'),
        TextInput::make('last_name'),
    ])
    ->columns(2);
