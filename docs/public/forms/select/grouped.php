<?php

declare(strict_types=1);

use Sylament\Forms\Components\Select;

return Select::make('team')
    ->options([
        'Engineering' => [
            'backend' => 'Backend',
            'frontend' => 'Frontend',
        ],
        'Operations' => [
            'support' => 'Customer support',
            'finance' => 'Finance',
        ],
    ]);
