<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Forms\Components\Textarea;
use Sylament\Forms\Components\TextInput;
use Sylament\Schemas\Components\Wizard;
use Sylament\Schemas\Components\Wizard\Step;

return Wizard::make([
    Step::make('Account')
        ->components([
            TextInput::make('name'),
            TextInput::make('email'),
        ]),
    Step::make('Address')
        ->components([
            TextInput::make('street'),
            TextInput::make('city'),
        ]),
    Step::make('Review')
        ->components([
            Textarea::make('notes'),
        ]),
])
    ->nextAction(
        fn(Action $action): Action => $action
            ->label('Continue')
            ->icon('heroicons:arrow-right-circle-20-solid'),
    )
    ->previousAction(
        fn(Action $action): Action => $action
            ->label('Go back')
            ->icon('heroicons:arrow-left-circle-20-solid'),
    );
