<?php

declare(strict_types=1);

use Sylament\Forms\Components\Repeater;
use Sylament\Forms\Components\TextInput;

return Repeater::make('links')
    ->defaultItems(3)
    ->itemLabel('Link')
    ->itemNumbers()
    ->components([
        TextInput::make('title'),
        TextInput::make('url'),
    ]);
