<?php

declare(strict_types=1);

use Sylament\Forms\Components\Repeater;
use Sylament\Forms\Components\TextInput;
use Sylament\Support\Enums\Alignment;

return Repeater::make('links')
    ->addActionLabel('Add link')
    ->addActionAlignment(Alignment::End)
    ->components([
        TextInput::make('title'),
        TextInput::make('url'),
    ]);
