<?php

declare(strict_types=1);

namespace Sylament\Panels\Auth\Pages\PasswordReset;

use Sylament\Panels\Auth\Concerns\HasUserClass;
use Sylament\Panels\Pages\SimplePage;
use Sylament\Panels\Panel;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * The page a panel's `passwordReset()` names for asking for a reset link.
 */
#[AsLiveComponent]
class RequestPasswordReset extends SimplePage
{
    use HasUserClass;

    public static function getRouteName(Panel $panel): string
    {
        return $panel->generateRouteName('auth.password-reset.request');
    }
}
