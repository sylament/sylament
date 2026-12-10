<?php

declare(strict_types=1);

use Sylament\Schemas\Components\Text;

return [
    Text::make('Order received'),
    Text::make('Payment failed')
        ->color('danger'),
    Text::make('Shipped')
        ->color('success'),
    Text::make('Total due: $48.00')
        ->color('neutral'),
];
