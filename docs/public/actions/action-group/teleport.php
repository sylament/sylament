<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Actions\ActionGroup;
use Sylament\Schemas\Components\Actions;

return Actions::make([
    ActionGroup::make([
        ActionGroup::make([
            Action::make('csv')
                ->label('As CSV'),
            Action::make('pdf')
                ->label('As PDF'),
        ])
            ->label('Export')
            ->dropdownTeleport(),
        Action::make('publish'),
        Action::make('archive'),
        Action::make('duplicate'),
        Action::make('delete'),
    ])
        ->dropdownMaxHeight('7rem'),
]);
