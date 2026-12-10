<?php

declare(strict_types=1);

namespace App\Enum;

use Sylament\Forms\Components\Select;
use Sylament\Support\Contracts\HasLabel;

enum PostVisibility: string implements HasLabel
{
    case Public = 'public';
    case Unlisted = 'unlisted';
    case Private = 'private';

    public function getLabel(): string
    {
        return match ($this) {
            self::Public => 'Everyone',
            self::Unlisted => 'Anyone with the link',
            self::Private => 'Only me',
        };
    }
}

return Select::make('visibility')
    ->options(PostVisibility::class);
