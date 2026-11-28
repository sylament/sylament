<?php

declare(strict_types=1);

namespace Sylament\Panels;

use LogicException;
use Sylament\Panels\DependencyInjection\PluginResolver;

abstract class Plugin implements Contracts\Plugin
{
    public static function make(): static
    {
        return PluginResolver::resolve()->instantiate(static::class);
    }

    public static function get(?Panel $panel = null): static
    {
        $panel ??= PluginResolver::resolve()->getCurrentPanel(static::class);

        foreach ($panel->getPlugins() as $plugin) {
            if ($plugin instanceof static) {
                return $plugin;
            }
        }

        throw new LogicException(sprintf('Plugin [%s] is not registered for panel [%s].', static::class, $panel->getId()));
    }

    public function boot(Panel $panel): void
    {
    }
}
