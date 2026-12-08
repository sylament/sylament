<?php

declare(strict_types=1);

use Sylament\Forms\Components\TextInput;

return [
    TextInput::make('invoice_number')
        ->default('INV-2041')
        ->disabled(),
    TextInput::make('customer_reference'),
];
