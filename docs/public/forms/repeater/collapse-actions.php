<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Forms\Components\Repeater;
use Sylament\Forms\Components\TextInput;

return Repeater::make('links')
    ->defaultItems(2)
    ->collapsible()
    ->collapseAction(
        fn(Action $action): Action => $action
            ->color('primary'),
    )
    ->expandAction(
        fn(Action $action): Action => $action
            ->color('primary'),
    )
    ->collapseAllAction(
        fn(Action $action): Action => $action
            ->color('primary'),
    )
    ->expandAllAction(
        fn(Action $action): Action => $action
            ->color('primary'),
    )
    ->components([
        TextInput::make('title'),
        TextInput::make('url'),
    ]);
