<?php

declare(strict_types=1);

namespace App\Enum;

use Sylament\Actions\Action;
use Sylament\Support\Contracts\ScalableIcon;
use Sylament\Support\Enums\IconSize;

enum AppIcon: string implements ScalableIcon
{
    case Edit = 'pencil-square';

    public function getIconForSize(IconSize $size): string
    {
        return match ($size) {
            IconSize::ExtraSmall,
            IconSize::Small => "heroicons:{$this->value}-16-solid",
            default => "heroicons:{$this->value}",
        };
    }
}

return Action::make('edit')
    ->icon(AppIcon::Edit)
    ->iconSize(IconSize::Small);
