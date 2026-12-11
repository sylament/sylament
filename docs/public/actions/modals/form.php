<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Forms\Components\TextInput;
use Symfony\Component\Translation\TranslatableMessage;

use function Symfony\Component\Translation\t;

return Action::make('inviteMember')
    ->schema([
        TextInput::make('email')
            ->email()
            ->required(),
    ])
    ->successNotificationTitle(
        fn(array $data): TranslatableMessage => t(
            'Invitation sent to %email%',
            [
                '%email%' => $data['email'],
            ],
        ),
    );
