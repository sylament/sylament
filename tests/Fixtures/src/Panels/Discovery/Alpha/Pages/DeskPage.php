<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Discovery\Alpha\Pages;

use Sylament\Panels\Pages\Page;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * A page a panel finds under the namespace it discovers.
 */
#[AsLiveComponent]
final class DeskPage extends Page
{
}
