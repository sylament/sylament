<?php

declare(strict_types=1);

use Sylament\Forms\Components\TextInput;
use Sylament\Schemas\Components\Fieldset;

return Fieldset::make('Shipping address')
    ->contained(false)
    ->components([
        TextInput::make('street'),
        TextInput::make('city'),
    ]);
