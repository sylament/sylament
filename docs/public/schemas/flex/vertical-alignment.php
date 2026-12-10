<?php

declare(strict_types=1);

use Sylament\Forms\Components\Textarea;
use Sylament\Forms\Components\TextInput;
use Sylament\Schemas\Components\Flex;
use Sylament\Support\Enums\VerticalAlignment;

return Flex::make([
    Textarea::make('bio'),
    TextInput::make('full_name'),
])
    ->verticalAlignment(VerticalAlignment::Center);
