<?php

declare(strict_types=1);

use Sylament\Forms\Components\Textarea;

return [
    Textarea::make('notes')
        ->rows(4)
        ->autosize(),
];
