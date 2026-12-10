<?php

declare(strict_types=1);

use Sylament\Forms\Components\TextInput;

return TextInput::make('title')
    ->maxLength(60)
    ->helperText(
        fn(TextInput $field): string => $field->getMaxLength() . ' characters at most',
    );
