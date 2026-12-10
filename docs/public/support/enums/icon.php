<?php

declare(strict_types=1);

namespace App\Enum;

use Sylament\Forms\Components\ToggleButtons;
use Sylament\Support\Contracts\HasIcon;

enum PostLayout: string implements HasIcon
{
    case Article = 'article';
    case Gallery = 'gallery';
    case Video = 'video';

    public function getIcon(): string
    {
        return match ($this) {
            self::Article => 'heroicons:document-text',
            self::Gallery => 'heroicons:photo',
            self::Video => 'heroicons:film',
        };
    }
}

return ToggleButtons::make('layout')
    ->options(PostLayout::class);
