<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Discovery\Alpha\Pages;

use Sylament\Panels\Pages\Page;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * An abstract page in the discovered namespace, which no discovery lists.
 */
#[AsLiveComponent]
abstract class BasePage extends Page
{
}
