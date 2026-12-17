<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\GatedDesk;

use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * The root desk's page at its panel's root, which sits at the site's root.
 */
#[AsLiveComponent]
final class RootDeskPage extends PingPage
{
    public static function getRoutePath(): string
    {
        return '/';
    }
}
