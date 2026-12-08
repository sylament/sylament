<?php

declare(strict_types=1);

use Sylament\Forms\Components\Select;
use Sylament\Forms\Components\Textarea;
use Sylament\Forms\Components\TextInput;
use Sylament\Schemas\Components\Section;

return Section::make('Contact us')
    ->icon('heroicons:chat-bubble-left-right')
    ->description('We answer every message within two working days.')
    ->columns(2)
    ->components([
        TextInput::make('name')
            ->required(),
        TextInput::make('email')
            ->email()
            ->prefixIcon('heroicons:envelope')
            ->required(),
        TextInput::make('company'),
        Select::make('topic')
            ->options([
                'billing' => 'Billing',
                'shipping' => 'Shipping',
                'returns' => 'Returns',
            ])
            ->required(),
        Textarea::make('message')
            ->required()
            ->columnSpanFull(),
    ]);
