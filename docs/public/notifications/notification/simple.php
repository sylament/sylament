<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Notifications\Notification;

return Action::make('publish')
    ->label('Publish post')
    ->action(function (): void {
        Notification::make()
            ->title('Post published')
            ->send();
    });
