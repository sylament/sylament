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
        Tab::make('Comments')
            ->badge(fn(): int => 12)
            ->lazyLoadedBadge()
            ->components([
                TextInput::make('new_comment'),
            ]),
    ]);
