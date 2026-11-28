<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Plugins;

/**
 * What the {@see GreetingAPanelProvider}'s `panel()` reads before it builds its panel: nothing, its resource's
 * panel, or the greeting plugin without a panel; a test arms it through `getContainer()` before the panels are built.
 */
final class BuildTimeRead
{
    public const string RESOURCE_PANEL = 'resource-panel';

    public const string PLUGIN_GET = 'plugin-get';

    public ?string $reads = null;
}
