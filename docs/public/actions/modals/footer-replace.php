<?php

declare(strict_types=1);

use Sylament\Actions\Action;

return Action::make('publish')
    ->modalHeading('Publish the post')
    ->modalFooterActions(fn(Action $action): array => [
        $action->makeModalSubmitAction('publishNow'),
        Action::make('remindMeLater')
            ->close(),
    ])
    ->successNotificationTitle('Post published');
