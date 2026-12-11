<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Forms\Components\TextInput;

return Action::make('inviteMember')
    ->schema([
        TextInput::make('email'),
    ])
    ->modalSubmitActionLabel('Send the invitation')
    ->modalCancelActionLabel('Not now')
    ->successNotificationTitle('Invitation sent');
