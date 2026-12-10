<?php

declare(strict_types=1);

use Sylament\Forms\Components\TextInput;

return TextInput::make('api_key')
    ->label('API key')
    ->default('sk_live_4f9a2c')
    ->copyable(
        copyMessage: 'Key copied',
        copyMessageDuration: 1500,
    );
