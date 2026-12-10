<?php

declare(strict_types=1);

use Sylament\Forms\Components\Checkbox;
use Sylament\Forms\Components\Repeater;
use Sylament\Forms\Components\TextInput;

return Repeater::make('members')
    ->default([
        ['username' => 'ada', 'primary' => true],
        ['username' => 'grace', 'primary' => false],
        ['username' => 'linus', 'primary' => false],
    ])
    ->components([
        TextInput::make('username'),
        Checkbox::make('primary')
            ->fixIndistinctState(),
    ]);
