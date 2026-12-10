<?php

declare(strict_types=1);

use Sylament\Forms\Components\TextInput;

return TextInput::make('currency')
    ->afterStateHydrated(function (TextInput $component, ?string $state): void {
        if ($state === null) {
            $component->state('EUR');
        }
    });
