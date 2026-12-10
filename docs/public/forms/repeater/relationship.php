<?php

declare(strict_types=1);

use Sylament\Forms\Components\Repeater;
use Sylament\Forms\Components\Textarea;
use Sylament\Forms\Components\TextInput;

return Repeater::make('sections')
    ->relationship()
    ->orderColumn('position')
    ->components([
        TextInput::make('heading'),
        Textarea::make('body'),
    ]);
