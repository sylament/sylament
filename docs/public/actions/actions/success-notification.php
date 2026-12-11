<?php

declare(strict_types=1);

use Sylament\Actions\Action;

return Action::make('publish')
    ->successNotificationTitle('Post published');
