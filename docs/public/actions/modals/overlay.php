<?php

declare(strict_types=1);

use Sylament\Actions\Action;

return Action::make('publish')
    ->modalHeading('Publish the post')
    ->extraModalFooterActions([
        Action::make('schedule')
            ->requiresConfirmation()
            ->overlayParentActions()
            ->successNotificationTitle('Publication scheduled'),
    ]);
