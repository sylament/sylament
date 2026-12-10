<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Forms\Components\Repeater;
use Sylament\Forms\Components\TextInput;

return Repeater::make('links')
    ->defaultItems(3)
    ->reorderableWithButtons()
    ->reorderAction(
        fn(Action $action): Action => $action
            ->color('primary'),
    )
    ->moveUpAction(
        fn(Action $action): Action => $action
            ->color('primary'),
    )
    ->moveDownAction(
        fn(Action $action): Action => $action
            ->color('primary'),
    )
    ->components([
        TextInput::make('title'),
        TextInput::make('url'),
    ]);
