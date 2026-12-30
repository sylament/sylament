<?php

declare(strict_types=1);

use Sylament\Tables\Columns\ImageColumn;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->records(fn(): array => [
        [
            'name' => 'Editorial team',
            'members' => [
                'data:image/gif;base64,R0lGODlhAQABAIAAAL4YXQAAACwAAAAAAQABAAACAkQBADs=',
                'data:image/gif;base64,R0lGODlhAQABAIAAAA50kAAAACwAAAAAAQABAAACAkQBADs=',
                'data:image/gif;base64,R0lGODlhAQABAIAAALRTCQAAACwAAAAAAQABAAACAkQBADs=',
                'data:image/gif;base64,R0lGODlhAQABAIAAAGtygAAAACwAAAAAAQABAAACAkQBADs=',
            ],
        ],
        [
            'name' => 'Review board',
            'members' => [
                'data:image/gif;base64,R0lGODlhAQABAIAAAA50kAAAACwAAAAAAQABAAACAkQBADs=',
                'data:image/gif;base64,R0lGODlhAQABAIAAALRTCQAAACwAAAAAAQABAAACAkQBADs=',
            ],
        ],
    ])
    ->columns([
        TextColumn::make('name'),
        ImageColumn::make('members')
            ->limit(3)
            ->limitedRemainingText()
            ->limitedRemainingTextTooltip('More members than shown'),
    ]);
