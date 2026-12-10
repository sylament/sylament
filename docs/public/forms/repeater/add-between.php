<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Forms\Components\Repeater;
use Sylament\Forms\Components\TextInput;

return Repeater::make('links')
    ->defaultItems(2)
    ->addBetweenAction(
        fn(Action $action): Action => $action
            ->visible(),
    )
    ->addBetweenActionLabel('Insert a link here')
    ->components([
        TextInput::make('title'),
        TextInput::make('url'),
    ]);
