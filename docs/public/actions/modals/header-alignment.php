<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Support\Enums\Alignment;

return Action::make('archive')
    ->modalHeading('Archive the post')
    ->modalDescription('Readers can no longer find an archived post.')
    ->modalIcon('heroicons:information-circle')
    ->modalAlignment(Alignment::Center)
    ->successNotificationTitle('Post archived');
