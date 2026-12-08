<?php

declare(strict_types=1);

namespace App\Enum;

use Sylament\Forms\Components\Select;
use Sylament\Support\Contracts\HasLabel;

enum PostStatus: string implements HasLabel
{
    case Draft = 'draft';
    case InReview = 'in_review';
    case Published = 'published';

    public function getLabel(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::InReview => 'In review',
            self::Published => 'Published',
        };
    }
}

return Select::make('status')
    ->options(PostStatus::class);
