<?php

declare(strict_types=1);

namespace App\Sylament\Pages;

use Sylament\Panels\Auth\Pages\EditProfile;
use Sylament\Panels\Panel;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

#[AsLiveComponent]
final class OpenProfile extends EditProfile
{
    public static function isEmailVerificationRequired(Panel $panel): bool
    {
        return false;
    }
}

return OpenProfile::class;
