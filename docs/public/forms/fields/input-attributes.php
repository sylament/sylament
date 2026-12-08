<?php

declare(strict_types=1);

use Sylament\Forms\Components\TextInput;

return [
    TextInput::make('license_key')
        ->extraInputAttributes(['spellcheck' => 'false']),
];
