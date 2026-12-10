<?php

declare(strict_types=1);

use Sylament\Forms\Components\TextInput;

return TextInput::make('reference')
    ->beforeStateDehydrated(
        function (TextInput $component, ?string $state): void {
            if ($state === null || $state === '') {
                $component->state('ORD-' . random_int(1000, 9999));
            }
        },
        shouldUpdateValidatedStateAfter: true,
    );
