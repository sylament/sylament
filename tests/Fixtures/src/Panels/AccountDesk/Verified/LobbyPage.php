<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\AccountDesk\Verified;

use Sylament\Panels\Panel;
use Sylament\Tests\Fixtures\Panels\GatedDesk\PingPage;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * The verified desk's home, which opens to a user whose address is not verified.
 */
#[AsLiveComponent]
final class LobbyPage extends PingPage
{
    protected static ?string $slug = '/';

    public static function isEmailVerificationRequired(Panel $panel): bool
    {
        return false;
    }
}
