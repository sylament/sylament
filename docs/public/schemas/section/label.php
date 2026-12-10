<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Forms\Components\TextInput;
use Sylament\Schemas\Components\Section;

return Section::make()
    ->label('Delivery')
    ->afterLabel(
        Action::make('times')
            ->label('Delivery times')
            ->url('https://example.com/delivery', shouldOpenInNewTab: true),
    )
    ->components([
        TextInput::make('street'),
        TextInput::make('city'),
    ]);
