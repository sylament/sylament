<?php

declare(strict_types=1);

use Sylament\Forms\Components\TagsInput;

return TagsInput::make('keywords')
    ->suggestions([
        'php',
        'symfony',
        'twig',
        'doctrine',
    ]);
