<?php

declare(strict_types=1);

use Sylament\Forms\Components\TagsInput;

return [
    TagsInput::make('hashtags')
        ->tagPrefix('#'),
    TagsInput::make('versions')
        ->tagSuffix('.x'),
];
