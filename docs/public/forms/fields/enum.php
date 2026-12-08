<?php

declare(strict_types=1);

namespace App\Enum;

use Sylament\Forms\Components\Select;

enum OrderStatus: string
{
    case Pending = 'pending';
    case Shipped = 'shipped';
    case Delivered = 'delivered';
}

return Select::make('status')
    ->enum(OrderStatus::class)
    ->default(OrderStatus::Pending);
