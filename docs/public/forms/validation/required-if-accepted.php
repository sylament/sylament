<?php

declare(strict_types=1);

use Sylament\Forms\Components\Checkbox;
use Sylament\Forms\Components\TextInput;

return [
    Checkbox::make('wants_newsletter')
        ->label('Send me the newsletter'),
    TextInput::make('newsletter_email')
        ->requiredIfAccepted('wants_newsletter'),
];
