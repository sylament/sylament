<?php

declare(strict_types=1);

use Sylament\Forms\Components\TextInput;
use Sylament\Schemas\Components\Tabs;
use Sylament\Schemas\Components\Tabs\Tab;
use Sylament\Support\Enums\IconPosition;

return Tabs::make('Account settings')
    ->tabs([
        Tab::make('Profile')
            ->icon('heroicons:user')
            ->components([
                TextInput::make('display_name'),
            ]),
        Tab::make('Notifications')
            ->icon('heroicons:envelope')
            ->iconPosition(IconPosition::After)
            ->components([
                TextInput::make('notification_email'),
            ]),
    ]);
