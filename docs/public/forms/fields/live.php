<?php

declare(strict_types=1);

use Sylament\Forms\Components\Select;
use Sylament\Schemas\State\Get;

return [
    Select::make('country')
        ->options([
            'sk' => 'Slovakia',
            'cz' => 'Czechia',
        ])
        ->live(),
    Select::make('city')
        ->options(fn(Get $get): array => match ($get('country')) {
            'sk' => [
                'bratislava' => 'Bratislava',
                'kosice' => 'Košice',
            ],
            'cz' => [
                'prague' => 'Prague',
                'brno' => 'Brno',
            ],
            default => [],
        }),
];
