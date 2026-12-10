<?php

declare(strict_types=1);

use Sylament\Forms\Components\TextInput;

return TextInput::make('postcode')
    ->regex('/^\d{3} ?\d{2}$/');
