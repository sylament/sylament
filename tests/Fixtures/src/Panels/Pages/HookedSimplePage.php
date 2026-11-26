<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Pages;

use Sylament\Panels\Pages\SimplePage;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * A simple page that declares nothing, rendered in the simple layout's hook positions.
 */
#[AsLiveComponent]
final class HookedSimplePage extends SimplePage
{
}
