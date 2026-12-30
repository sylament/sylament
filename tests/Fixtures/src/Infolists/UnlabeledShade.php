<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Infolists;

use Sylament\Support\Contracts\HasLabel;

/**
 * An enum that offers a label and has none for this case.
 */
enum UnlabeledShade: string implements HasLabel
{
    case Ochre = 'ochre';

    public function getLabel(): ?string
    {
        return null;
    }
}
