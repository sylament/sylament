<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Infolists;

use Sylament\Infolists\Components\ViewEntry;

/**
 * An entry whose class names it, so `make()` takes no name.
 */
class DefaultNamedEntry extends ViewEntry
{
    protected string $template = '@Fixtures/infolists/plain.html.twig';

    public static function getDefaultName(): string
    {
        return 'code';
    }
}
