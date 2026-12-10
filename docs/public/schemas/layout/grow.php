<?php

declare(strict_types=1);

use Sylament\Forms\Components\TextInput;
use Sylament\Schemas\Components\Flex;

return Flex::make([
    TextInput::make('search'),
    TextInput::make('author')
        ->grow(false),
]);
