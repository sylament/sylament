<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Forms\Components\TextInput;
use Sylament\Schemas\Components\Section;

return Section::make('Shipping address')
    ->headerActions([
        Action::make('addressBook')
            ->label('Address book')
            ->url('https://example.com/address-book', shouldOpenInNewTab: true),
    ])
    ->components([
        TextInput::make('street'),
        TextInput::make('city'),
    ]);
