<?php

declare(strict_types=1);

use Sylament\Actions\Action;

return Action::make('archive')
    ->modal()
    ->successNotificationTitle('Post archived');
