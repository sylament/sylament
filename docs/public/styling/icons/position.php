<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Support\Enums\IconPosition;

return Action::make('next')
    ->icon('heroicons:arrow-right-20-solid')
    ->iconPosition(IconPosition::After);
