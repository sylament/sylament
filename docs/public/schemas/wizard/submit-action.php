<?php

declare(strict_types=1);

use Sylament\Forms\Components\Textarea;
use Sylament\Forms\Components\TextInput;
use Sylament\Schemas\Components\Wizard;
use Sylament\Schemas\Components\Wizard\Step;

use function Sylament\Support\template;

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
    ->cancelAction(template('checkout/back_to_cart.html.twig'))
    ->submitAction(template('checkout/place_order.html.twig'));
