<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Forms\Components\TextInput;
use Sylament\Support\Enums\SlideOverPosition;

return Action::make('inviteMember')
    ->schema([
        TextInput::make('email'),
    ])
    ->slideOver()
    ->slideOverPosition(SlideOverPosition::Start)
    ->successNotificationTitle('Invitation sent');
