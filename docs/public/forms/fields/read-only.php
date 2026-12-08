<?php

declare(strict_types=1);

use Sylament\Forms\Components\TextInput;

return [
    TextInput::make('order_number')
        ->default('SY-2041')
        ->readOnly(),
];
