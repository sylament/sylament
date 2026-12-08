<?php

declare(strict_types=1);

use Sylament\Forms\Components\Textarea;

return [
    Textarea::make('keywords')
        ->disableGrammarly(),
];
