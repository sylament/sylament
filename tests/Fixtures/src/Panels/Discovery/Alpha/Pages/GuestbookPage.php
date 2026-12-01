<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Discovery\Alpha\Pages;

use Sylament\Panels\Pages\SimplePage;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * A simple page inside the discovered namespace, which no discovery lists.
 */
#[AsLiveComponent]
final class GuestbookPage extends SimplePage
{
}
