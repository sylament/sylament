<?php

declare(strict_types=1);

namespace App\Enum;

use Sylament\Forms\Components\Radio;
use Sylament\Support\Contracts\HasDescription;

enum CommentPolicy: string implements HasDescription
{
    case Open = 'open';
    case Members = 'members';
    case Closed = 'closed';

    public function getDescription(): string
    {
        return match ($this) {
            self::Open => 'Anyone can comment.',
            self::Members => 'Only signed-in users can comment.',
            self::Closed => 'No one can add a comment.',
        };
    }
}

return Radio::make('comment_policy')
    ->options(CommentPolicy::class);
