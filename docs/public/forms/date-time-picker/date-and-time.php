<?php

declare(strict_types=1);

use Sylament\Forms\Components\DatePicker;
use Sylament\Forms\Components\TimePicker;

return [
    DatePicker::make('starts_on'),
    TimePicker::make('opens_at'),
];
