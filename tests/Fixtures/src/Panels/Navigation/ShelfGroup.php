<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Navigation;

use Sylament\Support\Contracts\Collapsible;
use Sylament\Support\Contracts\HasIcon;
use Sylament\Support\Contracts\HasLabel;
use Symfony\Component\Translation\TranslatableMessage;
use Twig\Markup;

/**
 * Navigation groups carrying every contract a group reads off a case: a static group labelled by a message under an
 * icon, and a collapsed one labelled by markup.
 */
enum ShelfGroup: string implements Collapsible, HasIcon, HasLabel
{
    case Books = 'books';
    case Maps = 'maps';

    public function getLabel(): TranslatableMessage|Markup
    {
        return match ($this) {
            self::Books => new TranslatableMessage('navigation.books', [], 'fixtures-panels'),
            self::Maps => new Markup('<em>Maps</em>', 'UTF-8'),
        };
    }

    public function getIcon(): ?string
    {
        return $this === self::Books ? 'support:star' : null;
    }

    public function isCollapsible(): bool
    {
        return $this === self::Maps;
    }

    public function isCollapsed(): bool
    {
        return $this === self::Maps;
    }
}
