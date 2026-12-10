<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Forms\Components\TextInput;

return TextInput::make('api_key')
    ->label('API key')
    ->hintAction(
        Action::make('guide')
            ->label('Read the guide')
            ->url('https://symfony.com/doc/current/security.html'),
    );
