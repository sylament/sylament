<?php

declare(strict_types=1);

use Sylament\Forms\Components\Select;

return Select::make('country')
    ->options([
        'at' => 'Austria',
        'be' => 'Belgium',
        'cz' => 'Czechia',
        'de' => 'Germany',
        'dk' => 'Denmark',
        'es' => 'Spain',
        'fr' => 'France',
        'hu' => 'Hungary',
        'it' => 'Italy',
        'nl' => 'Netherlands',
        'pl' => 'Poland',
        'sk' => 'Slovakia',
    ])
    ->searchable()
    ->optionsLimit(5);
