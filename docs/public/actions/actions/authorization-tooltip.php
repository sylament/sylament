<?php

declare(strict_types=1);

use Sylament\Actions\Action;

return Action::make('publish')
    ->authorize(false)
    ->authorizationMessage('Only editors can publish posts.')
    ->authorizationTooltip();
