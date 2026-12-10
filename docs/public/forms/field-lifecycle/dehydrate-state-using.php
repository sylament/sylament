<?php

declare(strict_types=1);

use Sylament\Forms\Components\TextInput;

return TextInput::make('coupon')
    ->dehydrateStateUsing(
        fn(?string $state): string => mb_strtoupper((string) $state),
    );
