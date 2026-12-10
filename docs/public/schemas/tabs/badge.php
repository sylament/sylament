<?php

declare(strict_types=1);

use Sylament\Forms\Components\TextInput;
use Sylament\Schemas\Components\Tabs;
use Sylament\Schemas\Components\Tabs\Tab;

return Tabs::make('Project')
    ->tabs([
        Tab::make('Overview')
            ->components([
                TextInput::make('title'),
            ]),
        Tab::make('Tasks')
            ->badge(5)
            ->badgeColor(
                fn(?string $badge): string => (int) $badge > 3 ? 'warning' : 'gray',
            )
            ->components([
                TextInput::make('next_task'),
            ]),
    ]);
