<?php

declare(strict_types=1);

namespace Sylament\Panels\Auth\Pages;

use Sylament\Panels\Auth\Concerns\CanSendEmailVerification;
use Sylament\Panels\Auth\Concerns\HasUserClass;
use Sylament\Panels\Pages\SimplePage;
use Sylament\Panels\Panel;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * The page a panel's `registration()` names.
 */
#[AsLiveComponent]
class Register extends SimplePage
{
    use CanSendEmailVerification;
    use HasUserClass;

    public static function getRouteName(Panel $panel): string
    {
        return $panel->generateRouteName('auth.register');
    }
}
