<?php

declare(strict_types=1);

use Sylament\Forms\Components\TextInput;
use Sylament\Forms\Components\Toggle;
use Sylament\Schemas\Components\Section;
use Sylament\Schemas\State\Get;

return [
    Toggle::make('has_coupon')
        ->label('I have a coupon')
        ->live(),
    Section::make('Coupon')
        ->hiddenWhenAllChildComponentsHidden()
        ->components([
            TextInput::make('coupon_code')
                ->hidden(fn(Get $get): bool => ! $get('has_coupon')),
            TextInput::make('coupon_source')
                ->hidden(fn(Get $get): bool => ! $get('has_coupon')),
        ]),
];
