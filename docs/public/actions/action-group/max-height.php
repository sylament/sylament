<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Actions\ActionGroup;
use Sylament\Schemas\Components\Actions;

return Actions::make([
    ActionGroup::make([
        Action::make('publish'),
        Action::make('unpublish'),
        Action::make('archive'),
        Action::make('duplicate'),
        Action::make('delete'),
    ])
        ->dropdownMaxHeight('7rem'),
]);
