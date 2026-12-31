<?php

declare(strict_types=1);

namespace Sylament\Infolists\Components;

use Sylament\Support\Components\Concerns\CanBeCopied;
use Sylament\Support\Components\Concerns\CanWrap;
use Sylament\Support\Components\Concerns\HasColorItems;

class ColorEntry extends Entry
{
    use CanBeCopied;
    use CanWrap;
    use HasColorItems;

    protected string $template = '@SylamentInfolists/partials/ColorEntry/index.html.twig';

    public function canWrapByDefault(): bool
    {
        return true;
    }
}
