<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\AccountDesk\Verified;

use Sylament\Tests\Fixtures\Panels\GatedDesk\PingPage;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * A page that asks for a verified address as its panel does.
 */
#[AsLiveComponent]
final class MembersPage extends PingPage
{
    protected static ?string $slug = 'members';
}
