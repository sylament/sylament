<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Forms\Components\Repeater;
use Sylament\Forms\Components\TextInput;

return Repeater::make('links')
    ->defaultItems(2)
    ->cloneable()
    ->addAction(
        fn(Action $action): Action => $action
            ->icon('heroicons:plus-20-solid'),
    )
    ->cloneAction(
        fn(Action $action): Action => $action
            ->color('primary'),
    )
    ->deleteAction(
        fn(Action $action): Action => $action
            ->requiresConfirmation(),
    )
    ->components([
        TextInput::make('title'),
        TextInput::make('url'),
    ]);
