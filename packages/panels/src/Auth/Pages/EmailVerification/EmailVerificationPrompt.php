<?php

declare(strict_types=1);

namespace Sylament\Panels\Auth\Pages\EmailVerification;

use Sylament\Panels\Auth\Concerns\CanSendEmailVerification;
use Sylament\Panels\Pages\SimplePage;
use Sylament\Panels\Panel;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * The page a panel's `emailVerification()` names for a user whose address is not verified.
 */
#[AsLiveComponent]
class EmailVerificationPrompt extends SimplePage
{
    use CanSendEmailVerification;

    public static function getRouteName(Panel $panel): string
    {
        return $panel->generateRouteName('auth.email-verification.prompt');
    }
}
