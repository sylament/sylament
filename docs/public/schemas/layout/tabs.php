<?php

declare(strict_types=1);

use Sylament\Forms\Components\TextInput;
use Sylament\Schemas\Components\Tabs;
use Sylament\Schemas\Components\Tabs\Tab;

return Tabs::make('Account settings')
    ->tabs([
        Tab::make('Profile')
            ->icon('heroicons:user')
            ->components([
                TextInput::make('display_name'),
                TextInput::make('website')
                    ->url(),
            ]),
        Tab::make('Security')
            ->badge('New')
            ->components([
                TextInput::make('new_password')
                    ->password()
                    ->revealable(),
            ]),
    ]);
