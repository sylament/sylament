<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Forms\Components\Select;
use Sylament\Forms\Components\TextInput;

return Select::make('author')
    ->relationship('author', 'name')
    ->manageOptionForm([
        TextInput::make('name')
            ->required(),
        TextInput::make('email')
            ->required(),
    ])
    ->editOptionModalHeading('Edit the author')
    ->manageOptionActions(
        fn(Action $action): Action => $action
            ->modalSubmitActionLabel('Save author'),
    );
