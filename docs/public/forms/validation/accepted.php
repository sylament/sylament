<?php

declare(strict_types=1);

use Sylament\Forms\Components\Checkbox;

return Checkbox::make('terms')
    ->label('I accept the terms of service')
    ->accepted();
