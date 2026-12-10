<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Notifications\Notification;
use Sylament\Schemas\Components\Actions;
use Sylament\Support\Enums\Alignment;

return Actions::make([
    Action::make('save')
        ->label('Save draft')
        ->action(function (): void {
            Notification::make()
                ->title('Draft saved')
                ->success()
                ->send();
        }),
    Action::make('preview')
        ->label('Preview')
        ->url('https://example.com/preview', shouldOpenInNewTab: true),
])
    ->alignment(Alignment::End);
