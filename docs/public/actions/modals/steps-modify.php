<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Forms\Components\TextInput;
use Sylament\Schemas\Components\Wizard;
use Sylament\Schemas\Components\Wizard\Step;

return Action::make('createAccount')
    ->steps([
        Step::make('Account')
            ->components([
                TextInput::make('name'),
            ]),
        Step::make('Contact')
            ->components([
                TextInput::make('email'),
            ]),
    ])
    ->modifyWizardUsing(
        fn(Wizard $wizard): Wizard => $wizard
            ->hiddenHeader(),
    )
    ->successNotificationTitle('Account created');
