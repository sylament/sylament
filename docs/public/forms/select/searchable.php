<?php

declare(strict_types=1);

use Sylament\Forms\Components\Select;

return Select::make('country')
    ->options([
        'at' => 'Austria',
        'cz' => 'Czechia',
        'de' => 'Germany',
        'hu' => 'Hungary',
        'pl' => 'Poland',
        'sk' => 'Slovakia',
    ])
    ->searchable();
