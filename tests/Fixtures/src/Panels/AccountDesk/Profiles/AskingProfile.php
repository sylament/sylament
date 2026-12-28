<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\AccountDesk\Profiles;

use Sylament\Panels\Auth\Pages\EditProfile;
use Sylament\Panels\Panel;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * A profile page that asks for a verified address whatever its panel does.
 */
#[AsLiveComponent]
final class AskingProfile extends EditProfile
{
    public static function isEmailVerificationRequired(Panel $panel): bool
    {
        return true;
    }
}
