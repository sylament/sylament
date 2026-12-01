<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Discovery\Beta\Pages;

use Sylament\Panels\Pages\Page;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * A page of the second panel's namespace.
 */
#[AsLiveComponent]
final class BetaPage extends Page
{
}
