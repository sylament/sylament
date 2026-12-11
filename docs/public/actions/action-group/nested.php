<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Actions\ActionGroup;
use Sylament\Schemas\Components\Actions;

return Actions::make([
    ActionGroup::make([
        Action::make('publish'),
        ActionGroup::make([
            Action::make('csv')
                ->label('As CSV'),
            Action::make('pdf')
                ->label('As PDF'),
        ])
            ->label('Export'),
        Action::make('archive'),
    ]),
]);
