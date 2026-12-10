<?php

declare(strict_types=1);

use Sylament\Forms\Components\CheckboxList;

return CheckboxList::make('channels')
    ->options([
        'email' => 'Email',
        'sms' => 'SMS',
        'push' => 'Push notification',
    ]);
