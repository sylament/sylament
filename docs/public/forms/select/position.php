<?php

declare(strict_types=1);

use Sylament\Forms\Components\Select;

return Select::make('timezone')
    ->options([
        'Europe/Bratislava' => 'Bratislava',
        'Europe/Prague' => 'Prague',
        'Europe/Vienna' => 'Vienna',
    ])
    ->native(false)
    ->position('top');
