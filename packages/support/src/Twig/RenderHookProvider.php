<?php

declare(strict_types=1);

namespace Sylament\Support\Twig;

/**
 * Registers app-wide render hooks: `ViewManager` calls every provider's `renderHooks()` once, the first time a hook
 * renders, and accepts a registration only while one runs; a hook's closure reaches the provider's constructor
 * services through `$this`.
 */
abstract class RenderHookProvider
{
    abstract public function renderHooks(ViewManager $view): void;
}
