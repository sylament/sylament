<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Actions\ActionGroup;
use Sylament\Schemas\Components\Actions;

return Actions::make([
    ActionGroup::make([
        Action::make('profile'),
        Action::make('signOut'),
    ])
        ->label('Ada Lovelace')
        ->triggerTemplate('actions/account-trigger.html.twig'),
]);
