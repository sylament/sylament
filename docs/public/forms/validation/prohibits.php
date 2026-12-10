<?php

declare(strict_types=1);

use Sylament\Forms\Components\TextInput;

return [
    TextInput::make('coupon_code')
        ->prohibits('gift_card_code'),
    TextInput::make('gift_card_code'),
];
