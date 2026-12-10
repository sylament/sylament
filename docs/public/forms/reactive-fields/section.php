<?php

declare(strict_types=1);

use Sylament\Forms\Components\Select;
use Sylament\Schemas\Components\Section;
use Sylament\Schemas\State\Get;

return Section::make('Address')
    ->live()
    ->components([
        Select::make('country')
            ->options([
                'sk' => 'Slovakia',
                'cz' => 'Czechia',
            ]),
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
    ]);
