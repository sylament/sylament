<?php

declare(strict_types=1);

namespace App\Enum;

use Sylament\Forms\Components\Radio;
use Sylament\Support\Contracts\HasLabel;
use Symfony\Contracts\Translation\TranslatableInterface;

use function Symfony\Component\Translation\t;

enum CommentStatus: string implements HasLabel
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Spam = 'spam';

    public function getLabel(): TranslatableInterface
    {
        return match ($this) {
            self::Pending => t('Awaiting review'),
            self::Approved => t('Approved'),
            self::Spam => t('Marked as spam'),
        };
    }
}

return Radio::make('status')
    ->options(CommentStatus::class);
