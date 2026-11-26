<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Pages;

use Sylament\Panels\Pages\Page;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * A page naming a layout neither shipped one is: the fixture {@see \Sylament\Tests\Fixtures\Panels\KioskLayout}.
 */
#[AsLiveComponent]
final class ThirdLayoutPage extends Page
{
    protected static string $layout = 'Panels:KioskLayout';

    protected static ?string $slug = 'kiosk';

    protected static bool $shouldRegisterNavigation = false;
}
