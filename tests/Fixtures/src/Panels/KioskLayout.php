<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels;

use Sylament\Panels\Panel;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

/**
 * A third shell layout an application registers, taking the layout contract's five props.
 */
#[AsTwigComponent(name: 'Panels:KioskLayout', template: '@Fixtures/panels/kiosk-layout.html.twig')]
final class KioskLayout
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
