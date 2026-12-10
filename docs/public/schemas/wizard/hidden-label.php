<?php

declare(strict_types=1);

use Sylament\Forms\Components\Textarea;
use Sylament\Forms\Components\TextInput;
use Sylament\Schemas\Components\Wizard;
use Sylament\Schemas\Components\Wizard\Step;

return Wizard::make([
    Step::make('Account')
        ->hiddenLabel()
        ->description('Who the order is for')
        ->components([
            TextInput::make('name'),
            TextInput::make('email'),
        ]),
    Step::make('Address')
        ->description('Where we send it')
        ->components([
            TextInput::make('street'),
            TextInput::make('city'),
        ]),
    Step::make('Review')
        ->description('Anything we should know')
        ->components([
            Textarea::make('notes'),
        ]),
]);
