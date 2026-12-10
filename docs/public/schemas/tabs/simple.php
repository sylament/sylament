<?php

declare(strict_types=1);

use Sylament\Forms\Components\TextInput;
use Sylament\Schemas\Components\Tabs;
use Sylament\Schemas\Components\Tabs\Tab;

return Tabs::make('Account settings')
    ->tabs([
        Tab::make('Profile')
            ->components([
                TextInput::make('display_name'),
                TextInput::make('location'),
            ]),
        Tab::make('Security')
            ->components([
                TextInput::make('recovery_email'),
            ]),
    ]);
