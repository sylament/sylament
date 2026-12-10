<?php

declare(strict_types=1);

use Sylament\Forms\Components\TagsInput;

return TagsInput::make('keywords')
    ->default(['symfony', 'php', 'twig'])
    ->reorderable();
