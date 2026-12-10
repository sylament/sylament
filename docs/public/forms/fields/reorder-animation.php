<?php

declare(strict_types=1);

use Sylament\Forms\Components\TagsInput;

return TagsInput::make('keywords')
    ->default(['php', 'symfony', 'twig'])
    ->reorderable()
    ->reorderAnimationDuration(1000);
