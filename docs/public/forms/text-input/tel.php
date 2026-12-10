<?php

declare(strict_types=1);

use Sylament\Forms\Components\TextInput;

return TextInput::make('phone')
    ->tel()
    ->telRegex('/^\+421\d{9}$/');
