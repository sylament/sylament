<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Forms\Components\TextInput;
use Symfony\Component\Translation\TranslatableMessage;

use function Symfony\Component\Translation\t;

return Action::make('inviteMember')
    ->schema([
        TextInput::make('email'),
    ])
    ->mutateDataUsing(
        fn(array $data): array => [
            ...$data,
            'role' => 'member',
        ],
    )
    ->successNotificationTitle(
        fn(array $data): TranslatableMessage => t(
            'Invited %email% as a %role%',
            [
                '%email%' => $data['email'],
                '%role%' => $data['role'],
            ],
        ),
    );
