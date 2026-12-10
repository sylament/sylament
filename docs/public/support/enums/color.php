<?php

declare(strict_types=1);

namespace App\Enum;

use Sylament\Forms\Components\ToggleButtons;
use Sylament\Support\Contracts\HasColor;

enum ReviewDecision: string implements HasColor
{
    case Approve = 'approve';
    case Revise = 'revise';
    case Reject = 'reject';

    public function getColor(): string
    {
        return match ($this) {
            self::Approve => 'success',
            self::Revise => 'warning',
            self::Reject => 'danger',
        };
    }
}

return ToggleButtons::make('decision')
    ->options(ReviewDecision::class);
