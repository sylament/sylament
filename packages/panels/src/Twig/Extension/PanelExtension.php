<?php

declare(strict_types=1);

namespace Sylament\Panels\Twig\Extension;

use Sylament\Panels\CurrentPanel;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * @internal
 */
class PanelExtension extends AbstractExtension
{
    public function __construct(
        private readonly CurrentPanel $currentPanel,
    ) {
    }

    /**
     * @return array<TwigFunction>
     */
    public function getFunctions(): array
    {
        return [
            new TwigFunction('sy_current_panel', $this->currentPanel->get(...)),
        ];
    }
}
