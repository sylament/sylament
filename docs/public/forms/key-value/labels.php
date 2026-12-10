<?php

declare(strict_types=1);

use Sylament\Forms\Components\KeyValue;

return KeyValue::make('headers')
    ->keyLabel('Header name')
    ->valueLabel('Header value')
    ->keyPlaceholder('Accept')
    ->valuePlaceholder('application/json');
