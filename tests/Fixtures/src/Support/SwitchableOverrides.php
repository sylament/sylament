<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Support;

use BackedEnum;
use Sylament\Support\Contracts\CurrentOverrides;
use Twig\Markup;

/**
 * A current scope a test switches between calls of a service it builds over it, standing in for the request changing panels.
 */
final class SwitchableOverrides implements CurrentOverrides
{
    /**
     * @param array<string, array<int, string>|string> $colors
     * @param array<string, string|BackedEnum|Markup> $icons
     */
    public function __construct(
        public ?string $scopeKey = null,
        public array $colors = [],
        public array $icons = [],
    ) {
    }

    public function getScopeKey(): ?string
    {
        return $this->scopeKey;
    }

    public function getRenderHooks(): array
    {
        return [];
    }

    public function getColors(): array
    {
        return $this->colors;
    }

    public function getIcons(): array
    {
        return $this->icons;
    }
}
