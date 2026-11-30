<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Pages;

use Sylament\Panels\Pages\Page;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * A page that redeclares no navigation static, so it shares the base page's.
 */
#[AsLiveComponent]
final class ReadingRoomPage extends Page
{
}
