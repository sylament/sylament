<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Discovery\Alpha\Pages;

use Sylament\Panels\Pages\Page;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * A page inside the discovered namespace that opts out of discovery.
 */
#[AsLiveComponent]
final class HiddenPage extends Page
{
    protected static bool $isDiscovered = false;
}
