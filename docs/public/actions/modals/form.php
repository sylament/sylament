<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Forms\Components\TextInput;
use Sylament\Notifications\Notification;
use Symfony\Component\Translation\TranslatableMessage;

return Action::make('invite')
    ->label('Invite a member')
    ->icon('heroicons:envelope')
    ->schema([
        TextInput::make('email')
            ->email()
            ->required(),
    ])
    ->action(function (array $data): void {
        Notification::make()
            ->title(new TranslatableMessage('Invitation sent to %email%', [
                '%email%' => $data['email'],
            ]))
            ->success()
            ->send();
    });
