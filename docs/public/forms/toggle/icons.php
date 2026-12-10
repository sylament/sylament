<?php

declare(strict_types=1);

use Sylament\Forms\Components\Toggle;

return Toggle::make('is_published')
    ->onIcon('heroicons:check-20-solid')
    ->offIcon('heroicons:x-mark-20-solid');
