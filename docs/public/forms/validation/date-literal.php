<?php

declare(strict_types=1);

use Sylament\Forms\Components\DatePicker;

return DatePicker::make('birth_date')
    ->before('today');
