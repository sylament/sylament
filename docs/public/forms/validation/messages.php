<?php

declare(strict_types=1);

use Sylament\Forms\Components\TextInput;
use Sylament\Forms\Validation\RequiredValue;
use Symfony\Component\Validator\Constraints\Length;

return TextInput::make('username')
    ->required()
    ->minLength(3)
    ->validationMessages([
        RequiredValue::class => 'Choose a username.',
        Length::class => [
            'minMessage' => 'Use at least {{ limit }} characters.',
        ],
    ]);
