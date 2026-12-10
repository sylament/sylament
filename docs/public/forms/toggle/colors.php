<?php

declare(strict_types=1);

use Sylament\Forms\Components\Toggle;

return Toggle::make('is_published')
    ->onColor('success')
    ->offColor('danger');
