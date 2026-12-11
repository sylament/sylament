<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Actions\ActionGroup;
use Sylament\Schemas\Components\Actions;

return Actions::make([
    ActionGroup::make([
        Action::make('publish'),
        Action::make('archive'),
    ])
        ->button()
        ->label('Post actions')
        ->icon('heroicons:ellipsis-horizontal')
        ->color('primary'),
]);
