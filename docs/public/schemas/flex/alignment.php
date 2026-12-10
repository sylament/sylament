<?php

declare(strict_types=1);

use Sylament\Forms\Components\Checkbox;
use Sylament\Schemas\Components\Flex;
use Sylament\Support\Enums\Alignment;

return Flex::make([
    Checkbox::make('comments')
        ->grow(false),
    Checkbox::make('mentions')
        ->grow(false),
])
    ->alignment(Alignment::Between);
