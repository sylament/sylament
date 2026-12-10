<?php

declare(strict_types=1);

use Sylament\Forms\Components\Repeater;
use Sylament\Forms\Components\Select;
use Sylament\Forms\Components\TextInput;

return Repeater::make('members')
    ->default([
        ['username' => 'ada', 'role' => 'owner'],
        ['username' => 'grace', 'role' => null],
    ])
    ->components([
        TextInput::make('username'),
        Select::make('role')
            ->options([
                'owner' => 'Owner',
                'editor' => 'Editor',
                'viewer' => 'Viewer',
            ])
            ->disableOptionsWhenSelectedInSiblingRepeaterItems(),
    ]);
