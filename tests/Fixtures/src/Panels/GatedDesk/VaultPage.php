<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\GatedDesk;

use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * The gated desk's page under a rule of its own, `ROLE_SUPER`, which the panel's admin lacks.
 */
#[AsLiveComponent]
final class VaultPage extends PingPage {}
