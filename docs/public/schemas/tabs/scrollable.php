<?php

declare(strict_types=1);

use Sylament\Forms\Components\TextInput;
use Sylament\Schemas\Components\Tabs;
use Sylament\Schemas\Components\Tabs\Tab;

return Tabs::make('Account settings')
    ->scrollable(false)
    ->tabs([
        Tab::make('Profile')
            ->components([
                TextInput::make('display_name'),
            ]),
        Tab::make('Billing details')
            ->components([
                TextInput::make('billing_name'),
            ]),
        Tab::make('Shipping addresses')
            ->components([
                TextInput::make('shipping_street'),
            ]),
        Tab::make('Notification preferences')
            ->components([
                TextInput::make('notification_email'),
            ]),
        Tab::make('Security and sessions')
            ->components([
                TextInput::make('recovery_email'),
            ]),
        Tab::make('Connected applications')
            ->components([
                TextInput::make('webhook_url'),
            ]),
    ]);
