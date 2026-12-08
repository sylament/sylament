<?php

declare(strict_types=1);

use Sylament\Forms\Components\Select;

return Select::make('shipping')
    ->options([
        'standard' => 'Standard delivery within five working days, free of charge on every order over 50 euros, tracked by email',
        'express' => 'Express delivery on the next working day for every order placed before noon, in a delivery window you choose',
    ])
    ->native(false)
    ->wrapOptionLabels(false);
