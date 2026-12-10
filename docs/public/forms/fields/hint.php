<?php

declare(strict_types=1);

use Sylament\Forms\Components\TextInput;

return TextInput::make('api_key')
    ->label('API key')
    ->hint('Shown once')
    ->hintColor('warning');
