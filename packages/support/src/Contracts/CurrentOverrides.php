<?php

declare(strict_types=1);

namespace Sylament\Support\Contracts;

use BackedEnum;
use Closure;
use Twig\Markup;

/**
 * @internal the overrides of the scope the current request renders in, which panels answers from the current panel and the shared services merge over the app-wide values at render
 */
interface CurrentOverrides
{
    /**
     * @return string|null the key every cache a shared service keeps names the scope by, `null` when no scope is current
     */
    public function getScopeKey(): ?string;

    /**
     * @return array<string, array<string, array<int, Closure>>> each hook by name, then by scope (`''` for every scope), then by its registration index, which a hook keeps under each of its scopes
     */
    public function getRenderHooks(): array;

    /**
     * @return array<string, array<int, string>|string> each palette by name, a colour string or a shade map
     */
    public function getColors(): array;

    /**
     * @return array<string, string|BackedEnum|Markup> each icon by alias
     */
    public function getIcons(): array;
}
