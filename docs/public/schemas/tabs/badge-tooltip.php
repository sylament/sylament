<?php

declare(strict_types=1);

use Sylament\Forms\Components\TextInput;
use Sylament\Schemas\Components\Tabs;
use Sylament\Schemas\Components\Tabs\Tab;

return Tabs::make('Mailbox')
    ->tabs([
        Tab::make('Inbox')
            ->badge(2)
            ->badgeTooltip('2 unread messages')
            ->components([
                TextInput::make('search'),
            ]),
        Tab::make('Drafts')
            ->components([
                TextInput::make('draft_subject'),
            ]),
    ]);
