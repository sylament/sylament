<?php

declare(strict_types=1);

use Sylament\Forms\Components\TextInput;
use Sylament\Schemas\Components\View;

return [
    TextInput::make('quantity'),
    View::make('sylament/schemas/components/order-summary.html.twig')
        ->templateData([
            'unitPrice' => 12,
            'currency' => 'EUR',
        ]),
];
