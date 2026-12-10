<?php

declare(strict_types=1);

use Sylament\Forms\Components\Select;
use Sylament\Schemas\State\Get;
use Sylament\Schemas\State\Set;

return [
    Select::make('country')
        ->options([
            'sk' => 'Slovakia',
            'cz' => 'Czechia',
        ])
        ->live()
        ->afterStateUpdated(
            fn(Set $set): mixed => $set('city', null),
        ),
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
