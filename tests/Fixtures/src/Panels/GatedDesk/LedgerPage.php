<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\GatedDesk;

use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * The gated desk's page under its panel-wide rule, `ROLE_ADMIN`.
 */
#[AsLiveComponent]
final class LedgerPage extends PingPage {}
