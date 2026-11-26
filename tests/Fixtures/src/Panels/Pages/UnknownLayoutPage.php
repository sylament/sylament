<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Pages;

use Sylament\Panels\Pages\Page;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * A page naming a layout no Twig component registers.
 */
#[AsLiveComponent]
final class UnknownLayoutPage extends Page
{
    protected static string $layout = 'App:MissingLayout';

    protected static ?string $slug = 'missing-layout';

    protected static bool $shouldRegisterNavigation = false;
}
