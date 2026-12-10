<?php

declare(strict_types=1);

use Sylament\Forms\Components\TextInput;
use Sylament\Schemas\Components\Section;
use Sylament\Schemas\Schema;

return Section::make('Shipping address')
    ->aboveContent('Orders placed before noon ship the same day.')
    ->belowContent(Schema::end(['Prices include VAT.']))
    ->components([
        TextInput::make('street'),
        TextInput::make('city'),
    ]);
