<?php

declare(strict_types=1);

use Sylament\Actions\Action;

return Action::make('showTips')
    ->modalHeading('Writing tips')
    ->modalDescription('Keep the title under 60 characters.')
    ->modalClickThrough();
