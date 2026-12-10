<?php

declare(strict_types=1);

use Sylament\Forms\Components\TextInput;

return TextInput::make('name')
    ->default('ada lovelace')
    ->formatStateUsing(fn(?string $state): string => ucwords((string) $state));
