<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Forms\Components\TextInput;
use Sylament\Support\Enums\Alignment;

return Action::make('inviteMember')
    ->schema([
        TextInput::make('email'),
    ])
    ->modalFooterActionsAlignment(Alignment::End)
    ->successNotificationTitle('Invitation sent');
