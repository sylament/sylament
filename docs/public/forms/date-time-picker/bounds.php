<?php

declare(strict_types=1);

use Sylament\Forms\Components\DatePicker;

return DatePicker::make('booking_date')
    ->minDate('2026-01-01')
    ->maxDate('2026-12-31');
