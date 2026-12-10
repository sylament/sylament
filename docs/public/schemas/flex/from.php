<?php

declare(strict_types=1);

use Sylament\Forms\Components\TextInput;
use Sylament\Schemas\Components\Flex;

return Flex::make([
    TextInput::make('first_name'),
    TextInput::make('last_name'),
])
    ->from('md');
