<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Navigation;

/**
 * Navigation groups that implement no contract, so each is labelled by its case name.
 */
enum PlainShelf
{
    case Novels;
    case Poems;
}
