<?php

declare(strict_types=1);

use Sylament\Forms\Components\ToggleButtons;

return ToggleButtons::make('channels')
    ->options([
        'email' => 'Email',
        'sms' => 'SMS',
        'push' => 'Push',
    ])
    ->multiple();
