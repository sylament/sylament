<?php

declare(strict_types=1);

namespace Sylament\Panels\Icons;

use BackedEnum;
use Sylament\Panels\PanelRegistry;
use Symfony\UX\Icons\IconFinderInterface;

/**
 * @internal the icons every registered panel's `icons()` names, so `ux:icons:lock` and the cache warmer see them
 */
class PanelIconFinder implements IconFinderInterface
{
    public function __construct(
        private readonly PanelRegistry $registry,
    ) {
    }

    public function icons(): iterable
    {
        foreach ($this->registry->all() as $panel) {
            foreach ($panel->getIcons() as $icon) {
                if (is_string($icon)) {
                    yield $icon;
                } elseif ($icon instanceof BackedEnum) {
                    yield (string) $icon->value;
                }
            }
        }
    }
}
