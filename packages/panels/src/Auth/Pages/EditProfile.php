<?php

declare(strict_types=1);

namespace Sylament\Panels\Auth\Pages;

use Sylament\Panels\Auth\Concerns\CanSendEmailVerification;
use Sylament\Panels\Pages\Page;
use Sylament\Panels\Panel;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * The page a panel's `profile()` names, mounted at its own slug.
 */
#[AsLiveComponent]
class EditProfile extends Page
{
    use CanSendEmailVerification;

    protected static bool $isDiscovered = false;

    protected static bool $shouldRegisterNavigation = false;

    public static function getSlug(): string
    {
        return static::$slug ?? 'profile';
    }

    public static function getRouteName(Panel $panel): string
    {
        return $panel->generateRouteName('auth.profile');
    }
}
