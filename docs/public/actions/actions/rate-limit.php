<?php

declare(strict_types=1);

use Sylament\Actions\Action;

return Action::make('publish')
    ->rateLimit(5)
    ->rateLimitedNotificationTitle('Too many posts published');
