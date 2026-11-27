<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Support;

use BackedEnum;
use Closure;
use Sylament\Support\Contracts\CurrentOverrides;
use Twig\Markup;

/**
 * The current scope's key, hooks, colours and icons a test hands a service it builds, standing in for a panel's.
 */
final readonly class FixedOverrides implements CurrentOverrides
{
    /**
     * @param array<string, array<string, array<int, Closure>>> $hooks
     * @param array<string, array<int, string>|string> $colors
     * @param array<string, string|BackedEnum|Markup> $icons
     */
    public function __construct(
        private array $hooks = [],
        private ?string $scopeKey = null,
        private array $colors = [],
        private array $icons = [],
    ) {
    }

    public function getScopeKey(): ?string
    {
        return $this->scopeKey;
    }

    public function getRenderHooks(): array
    {
        return $this->hooks;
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
