<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Infolists;

use Sylament\Support\Contracts\HasLabel;

/**
 * An enum that offers a label and has none for one case, and a blank one for the other.
 */
enum UnlabeledShade: string implements HasLabel
{
    case Ochre = 'ochre';
    case Umber = 'umber';

    public function getLabel(): ?string
    {
        return $this === self::Ochre ? null : '';
    }
}
