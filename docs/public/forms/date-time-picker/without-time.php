<?php

declare(strict_types=1);

use Sylament\Forms\Components\DateTimePicker;

return DateTimePicker::make('due_on')
    ->time(false);
