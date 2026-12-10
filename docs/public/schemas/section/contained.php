<?php

declare(strict_types=1);

use Sylament\Forms\Components\TextInput;
use Sylament\Schemas\Components\Section;

return Section::make('Shipping address')
    ->contained(false)
    ->components([
        TextInput::make('street'),
        TextInput::make('city'),
    ]);
