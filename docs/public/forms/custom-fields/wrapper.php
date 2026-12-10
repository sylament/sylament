<?php

declare(strict_types=1);

use App\Sylament\Forms\Components\Rating;

return Rating::make('rating')
    ->fieldWrapperView('CompactFieldWrapper');
