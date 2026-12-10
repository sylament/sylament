<?php

declare(strict_types=1);

use Sylament\Forms\Components\Textarea;
use Sylament\Schemas\Schema;

return Textarea::make('bio')
    ->maxLength(500)
    ->belowContent(Schema::between([
        'Shown on your public profile.',
        'Up to 500 characters.',
    ]));
