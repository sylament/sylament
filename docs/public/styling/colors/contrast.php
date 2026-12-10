<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Schemas\Components\Actions;

return Actions::make([
    Action::make('publish')
        ->color('primary'),
    Action::make('archive')
        ->color('warning'),
]);
