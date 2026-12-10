<?php

declare(strict_types=1);

use Sylament\Forms\Components\TextInput;
use Sylament\Schemas\Components\Section;

return Section::make('Profile')
    ->aside()
    ->contentBefore()
    ->components([
        TextInput::make('name'),
        TextInput::make('city'),
    ]);
