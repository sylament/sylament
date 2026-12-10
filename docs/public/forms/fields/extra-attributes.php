<?php

declare(strict_types=1);

use Sylament\Forms\Components\TextInput;

return TextInput::make('postcode')
    ->extraAttributes(['style' => 'max-width: 12rem']);
