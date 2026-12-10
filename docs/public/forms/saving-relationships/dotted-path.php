<?php

declare(strict_types=1);

use Sylament\Forms\Components\Textarea;
use Sylament\Forms\Components\TextInput;

return [
    TextInput::make('seo.title'),
    Textarea::make('seo.description'),
];
