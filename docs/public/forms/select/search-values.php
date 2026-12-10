<?php

declare(strict_types=1);

use Sylament\Forms\Components\Select;

return Select::make('currency')
    ->options([
        'CZK' => 'Czech koruna',
        'EUR' => 'Euro',
        'HUF' => 'Hungarian forint',
        'PLN' => 'Polish złoty',
    ])
    ->searchable()
    ->searchValues()
    ->searchLabels(false);
