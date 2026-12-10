<?php

declare(strict_types=1);

use Sylament\Forms\Components\TextInput;

return TextInput::make('api_key')
    ->label('API key')
    ->hintIcon(
        'heroicons:information-circle',
        tooltip: 'Create a new key if you lose this one.',
    );
