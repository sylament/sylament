<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Forms\Components\TextInput;
use Sylament\Notifications\Notification;
use Sylament\Schemas\Components\Section;
use Sylament\Support\Enums\Alignment;

return Section::make('Shipping address')
    ->footerActions([
        Action::make('save')
            ->label('Save address')
            ->action(function (): void {
                Notification::make()
                    ->title('Address saved')
                    ->success()
                    ->send();
            }),
    ])
    ->footerActionsAlignment(Alignment::End)
    ->components([
        TextInput::make('street'),
        TextInput::make('city'),
    ]);
