<?php

declare(strict_types=1);

use Sylament\Forms\Components\Select;
use Sylament\Forms\Components\TextInput;

return [
    Select::make('plan')
        ->options([
            'free' => 'Free',
            'pro' => 'Pro',
        ]),
    TextInput::make('custom_domain')
        ->prohibitedIf('plan', 'free'),
];
