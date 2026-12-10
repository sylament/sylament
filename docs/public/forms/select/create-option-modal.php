<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Forms\Components\Select;
use Sylament\Forms\Components\TextInput;

return Select::make('author')
    ->relationship('author', 'name')
    ->createOptionForm([
        TextInput::make('name')
            ->required(),
        TextInput::make('email')
            ->required(),
    ])
    ->createOptionModalHeading('Add an author')
    ->createOptionAction(
        fn(Action $action): Action => $action
            ->modalSubmitActionLabel('Add author'),
    );
