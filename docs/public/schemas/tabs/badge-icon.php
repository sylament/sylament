<?php

declare(strict_types=1);

use Sylament\Forms\Components\TextInput;
use Sylament\Schemas\Components\Tabs;
use Sylament\Schemas\Components\Tabs\Tab;
use Sylament\Support\Enums\IconPosition;

return Tabs::make('Mailbox')
    ->tabs([
        Tab::make('Inbox')
            ->badge(2)
            ->badgeIcon('heroicons:envelope')
            ->badgeIconPosition(IconPosition::After)
            ->components([
                TextInput::make('search'),
            ]),
        Tab::make('Drafts')
            ->components([
                TextInput::make('draft_subject'),
            ]),
    ]);
