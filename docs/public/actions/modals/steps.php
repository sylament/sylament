<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Forms\Components\TextInput;
use Sylament\Schemas\Components\Wizard\Step;
use Symfony\Component\Translation\TranslatableMessage;

use function Symfony\Component\Translation\t;

return Action::make('createAccount')
    ->steps([
        Step::make('Account')
            ->components([
                TextInput::make('name')
                    ->required(),
            ]),
        Step::make('Contact')
            ->components([
                TextInput::make('email'),
            ]),
    ])
    ->successNotificationTitle(
        fn(array $data): TranslatableMessage => t(
            'Account created for %name%',
            [
                '%name%' => $data['name'],
            ],
        ),
    );
