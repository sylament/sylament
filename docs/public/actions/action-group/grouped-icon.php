<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Actions\ActionGroup;
use Sylament\Schemas\Components\Actions;

return Actions::make([
    ActionGroup::make([
        Action::make('preview')
            ->groupedIcon('heroicons:eye-20-solid'),
        Action::make('duplicate')
            ->groupedIcon('heroicons:square-2-stack-20-solid'),
        Action::make('delete')
            ->groupedIcon('heroicons:trash-20-solid'),
    ]),
]);
