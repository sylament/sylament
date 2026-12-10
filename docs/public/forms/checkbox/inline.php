<?php

declare(strict_types=1);

use Sylament\Forms\Components\Checkbox;

return [
    Checkbox::make('newsletter'),

    Checkbox::make('digest')
        ->inline(false),
];
