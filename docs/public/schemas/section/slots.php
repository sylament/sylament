<?php

declare(strict_types=1);

use Sylament\Forms\Components\TextInput;
use Sylament\Schemas\Components\Section;

return Section::make('Shipping address')
    ->afterHeader('Last used on 3 March')
    ->footer('Delivery takes three to five days.')
    ->components([
        TextInput::make('street'),
        TextInput::make('city'),
    ]);
