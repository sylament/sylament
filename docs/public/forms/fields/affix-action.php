<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Forms\Components\TextInput;

return [
    TextInput::make('website')
        ->url()
        ->prefixAction(
            Action::make('visit')
                ->label('Visit the website')
                ->icon('heroicons:arrow-top-right-on-square')
                ->url('https://example.com', shouldOpenInNewTab: true),
        ),
];
