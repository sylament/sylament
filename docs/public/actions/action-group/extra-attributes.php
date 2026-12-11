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
        ->extraDropdownAttributes([
            'style' => 'border: 1px dashed currentcolor',
        ]),
]);
