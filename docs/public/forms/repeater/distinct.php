<?php

declare(strict_types=1);

use Sylament\Forms\Components\Repeater;
use Sylament\Forms\Components\TextInput;

return Repeater::make('members')
    ->default([
        ['username' => 'ada'],
        ['username' => 'ada'],
    ])
    ->components([
        TextInput::make('username')
            ->distinct(),
    ]);
