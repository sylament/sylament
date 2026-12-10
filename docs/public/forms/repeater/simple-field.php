<?php

declare(strict_types=1);

use Sylament\Forms\Components\Repeater;
use Sylament\Forms\Components\TextInput;

return Repeater::make('keywords')
    ->default(['symfony', 'twig'])
    ->simple(
        TextInput::make('keyword'),
    );
