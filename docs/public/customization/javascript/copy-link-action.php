<?php

declare(strict_types=1);

use Sylament\Actions\Action;

return Action::make('copyLink')
    ->liveComponentClickHandlerEnabled(false)
    ->extraAttributes([
        'data-action' => 'share-link#copy',
    ], merge: true);
