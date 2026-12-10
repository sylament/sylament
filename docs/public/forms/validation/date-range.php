<?php

declare(strict_types=1);

use Sylament\Forms\Components\DatePicker;

return [
    DatePicker::make('starts_on'),
    DatePicker::make('ends_on')
        ->after('starts_on'),
];
