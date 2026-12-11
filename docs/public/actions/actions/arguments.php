<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Notifications\Notification;

use function Symfony\Component\Translation\t;

return Action::make('publish')
    ->arguments(['channel' => 'newsletter'])
    ->action(function (array $arguments): void {
        Notification::make()
            ->title(t(
                'Published to the %channel% channel',
                ['%channel%' => $arguments['channel']],
            ))
            ->send();
    });
