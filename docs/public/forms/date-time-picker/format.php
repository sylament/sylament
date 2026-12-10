<?php

declare(strict_types=1);

use Sylament\Forms\Components\DatePicker;

return DatePicker::make('invoice_date')
    ->format('d.m.Y');
