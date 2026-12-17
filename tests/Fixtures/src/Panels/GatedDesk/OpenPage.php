<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\GatedDesk;

use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * The gated desk's guest page, under a `PUBLIC_ACCESS` rule of its own.
 */
#[AsLiveComponent]
final class OpenPage extends PingPage {}
