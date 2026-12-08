<?php

declare(strict_types=1);

use Sylament\Forms\Components\Select;

return Select::make('plan')
    ->options([
        'free' => 'Free',
        'team' => 'Team',
        'enterprise' => 'Enterprise',
    ])
    ->default('free')
    ->selectablePlaceholder(false);
