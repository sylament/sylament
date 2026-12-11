<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Schemas\Components\Actions;

return Actions::make([
    Action::make('save')
        ->label('Save draft')
        ->successNotificationTitle('Draft saved'),
    Action::make('preview')
        ->label('Preview')
        ->url('https://example.com/preview', shouldOpenInNewTab: true),
])
    ->label('Publishing');
