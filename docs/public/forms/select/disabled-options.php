<?php

declare(strict_types=1);

use Sylament\Forms\Components\Select;

return Select::make('priority')
    ->options([
        'low' => 'Low',
        'normal' => 'Normal',
        'urgent' => 'Urgent',
    ])
    ->disableOptionWhen(static fn(string $value): bool => $value === 'urgent');
