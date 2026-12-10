<?php

declare(strict_types=1);

use Sylament\Forms\Components\TextInput;
use Sylament\Schemas\Components\Grid;

return Grid::make(2)
    ->components([
        TextInput::make('title')
            ->columnOrder(2),
        TextInput::make('slug')
            ->columnOrder(1),
    ]);
