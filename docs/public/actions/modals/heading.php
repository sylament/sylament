<?php

declare(strict_types=1);

use Sylament\Actions\Action;

return Action::make('publish')
    ->modalHeading('Publish the post')
    ->modalDescription('Subscribers receive an email when you publish.')
    ->successNotificationTitle('Post published');
