<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels;

use Sylament\Panels\Panel;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

/**
 * A layout an application registers that renders the live topbar and sidebar by their bare tags, around the page.
 */
#[AsTwigComponent(name: 'Panels:LiveShellLayout', template: '@Fixtures/panels/live-shell-layout.html.twig')]
final class LiveShellLayout
{
    public ?Panel $panel = null;

    public string $maxContentWidthClass = '';

    public bool $hasTopbar = true;

    /**
     * @var array<string>
     */
    public array $renderHookScopes = [];

    /**
     * @var array<string, mixed>
     */
    public array $layoutData = [];
}
