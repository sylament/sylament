<?php

declare(strict_types=1);

use Sylament\Forms\Components\Repeater;
use Sylament\Forms\Components\TextInput;

return Repeater::make('steps')
    ->defaultItems(3)
    ->labelBetweenItems('Then')
    ->components([
        TextInput::make('title'),
        TextInput::make('instruction'),
    ]);
