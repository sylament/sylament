<?php

declare(strict_types=1);

use Sylament\Forms\Components\TextInput;

return [
    TextInput::make('vat_number')
        ->label('VAT number')
        ->regex('/^[A-Z]{2}\d{8,10}$/')
        ->belowErrorMessage('Your VAT number is on every invoice we send you.'),
];
