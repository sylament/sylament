<?php

declare(strict_types=1);

use Sylament\Actions\Action;

return Action::make('publish')
    ->requiresConfirmation()
    ->successNotificationTitle('Post published');
