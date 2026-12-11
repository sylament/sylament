<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Notifications\Notification;

return Action::make('publish')
    ->label('Publish post')
    ->action(function (): void {
        Notification::make()
            ->title('Post published')
            ->actions([
                Action::make('view')
                    ->label('View post')
                    ->url('https://example.com/post', shouldOpenInNewTab: true),
                Action::make('dismiss')
                    ->label('Dismiss')
                    ->close(),
            ])
            ->send();
    });
