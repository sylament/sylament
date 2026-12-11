<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Actions\ActionGroup;
use Sylament\Schemas\Components\Actions;

return Actions::make([
    ActionGroup::make([
        Action::make('publish')
            ->successNotificationTitle('Post published'),
        Action::make('archive')
            ->successNotificationTitle('Post archived'),
        Action::make('duplicate')
            ->successNotificationTitle('Post duplicated'),
    ]),
]);
