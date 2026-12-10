<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Schemas\Components\Actions;

return Actions::make([
    Action::make('primary')
        ->color('primary'),
    Action::make('gray')
        ->color('gray'),
    Action::make('danger')
        ->color('danger'),
    Action::make('warning')
        ->color('warning'),
    Action::make('success')
        ->color('success'),
    Action::make('info')
        ->color('info'),
]);
