<?php

declare(strict_types=1);

use Sylament\Schemas\Components\Text;
use Sylament\Support\Enums\TextSize;

return [
    Text::make('Free delivery over $50')
        ->size(TextSize::ExtraSmall),
    Text::make('Free delivery over $50')
        ->size(TextSize::Small),
    Text::make('Free delivery over $50')
        ->size(TextSize::Medium),
    Text::make('Free delivery over $50')
        ->size(TextSize::Large),
];
