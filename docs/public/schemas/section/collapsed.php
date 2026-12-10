<?php

declare(strict_types=1);

use Sylament\Forms\Components\TextInput;
use Sylament\Schemas\Components\Section;

return Section::make('Delivery notes')
    ->collapsed()
    ->components([
        TextInput::make('instructions')
            ->default('Leave the parcel at the back door.'),
    ]);
