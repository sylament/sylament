<?php

declare(strict_types=1);

use Sylament\Forms\Components\KeyValue;

return KeyValue::make('headers')
    ->default([
        'Accept' => 'application/json',
        'Content-Type' => 'application/json',
        'Cache-Control' => 'no-cache',
    ])
    ->addable(false);
