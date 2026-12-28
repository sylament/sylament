<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\AccountDesk\Verified;

use Sylament\Panels\Panel;
use Sylament\Tests\Fixtures\Panels\GatedDesk\PingPage;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * A page that asks for a verified address whatever its panel does.
 */
#[AsLiveComponent]
final class AskingPage extends PingPage
{
    protected static ?string $slug = 'asking';

    public static function isEmailVerificationRequired(Panel $panel): bool
    {
        return true;
    }
}
