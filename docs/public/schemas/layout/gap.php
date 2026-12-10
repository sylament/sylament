<?php

declare(strict_types=1);

use Sylament\Forms\Components\Checkbox;
use Sylament\Schemas\Components\Group;

return Group::make([
    Checkbox::make('comments'),
    Checkbox::make('mentions'),
    Checkbox::make('newsletter'),
])
    ->gap(false);
