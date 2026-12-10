<?php

declare(strict_types=1);

use Sylament\Forms\Components\TimePicker;

return TimePicker::make('opens_at')
    ->minutesStep(15);
