<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Pages;

use Sylament\Panels\Pages\Page;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * A page naming the fixture layout that renders the live shell by its bare tags: {@see \Sylament\Tests\Fixtures\Panels\LiveShellLayout}.
 */
#[AsLiveComponent]
final class LiveShellLayoutPage extends Page
{
    protected static string $layout = 'Panels:LiveShellLayout';

    protected static ?string $slug = 'own-layout';

    protected static bool $shouldRegisterNavigation = false;
}
