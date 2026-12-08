<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Forms\Components\TextInput;

return [
    TextInput::make('api_key')
        ->label('API key')
        ->hint('Shown once')
        ->hintIcon('heroicons:information-circle', tooltip: 'Create a new key if you lose this one.')
        ->hintColor('warning')
        ->hintAction(
            Action::make('guide')
                ->label('Read the guide')
                ->url('https://symfony.com/doc/current/security.html'),
        ),
];
