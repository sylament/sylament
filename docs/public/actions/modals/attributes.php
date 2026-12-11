<?php

declare(strict_types=1);

use Sylament\Actions\Action;

return Action::make('archive')
    ->modalHeading('Archive the post')
    ->extraModalWindowAttributes([
        'style' => ['border: 2px solid teal'],
    ])
    ->extraModalOverlayAttributes([
        'style' => ['background-color: rgb(13 148 136 / 0.4)'],
    ])
    ->successNotificationTitle('Post archived');
