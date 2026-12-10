<?php

declare(strict_types=1);

use Sylament\Forms\Components\TextInput;

return TextInput::make('title')
    ->live()
    ->helperText(
        fn(?string $state): string => mb_strlen($state ?? '') . ' characters',
    );
