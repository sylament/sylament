<?php

declare(strict_types=1);

use App\Enum\OrderStatus;
use Sylament\Forms\Components\Select;

return Select::make('order_status')
    ->options(OrderStatus::class);
