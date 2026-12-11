<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Notifications\Notification;
use Sylament\Schemas\Components\Actions;

return Actions::make([
    Action::make('success')
        ->label('Success')
        ->action(function (): void {
            Notification::make()
                ->title('Post published')
                ->success()
                ->send();
        }),
    Action::make('info')
        ->label('Info')
        ->action(function (): void {
            Notification::make()
                ->title('Review requested')
                ->info()
                ->send();
        }),
    Action::make('warning')
        ->label('Warning')
        ->action(function (): void {
            Notification::make()
                ->title('Post has no image')
                ->warning()
                ->send();
        }),
    Action::make('danger')
        ->label('Danger')
        ->action(function (): void {
            Notification::make()
                ->title('Post could not be published')
                ->danger()
                ->send();
        }),
]);
