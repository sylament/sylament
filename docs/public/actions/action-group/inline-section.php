<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Actions\ActionGroup;
use Sylament\Schemas\Components\Actions;

return Actions::make([
    ActionGroup::make([
        Action::make('publish'),
        ActionGroup::make([
            Action::make('archive'),
            Action::make('duplicate'),
        ])
            ->dropdown(false),
        Action::make('delete'),
    ]),
]);
