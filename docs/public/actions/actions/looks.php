<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Schemas\Components\Actions;

return Actions::make([
    Action::make('preview')
        ->link(),
    Action::make('delete')
        ->icon('heroicons:trash')
        ->iconButton(),
    Action::make('inReview')
        ->badge(),
]);
