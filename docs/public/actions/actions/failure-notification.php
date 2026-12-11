<?php

declare(strict_types=1);

use Sylament\Actions\Action;

return Action::make('publish')
    ->action(function (Action $action): void {
        $action->failure();
    })
    ->failureNotificationTitle('Publishing failed');
