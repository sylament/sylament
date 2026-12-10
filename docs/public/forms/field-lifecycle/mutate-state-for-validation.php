<?php

declare(strict_types=1);

use Sylament\Forms\Components\TextInput;

return TextInput::make('iban')
    ->regex('/^[A-Z]{2}\d{22}$/')
    ->mutateStateForValidationUsing(
        fn(?string $state): string => str_replace(' ', '', (string) $state),
    );
