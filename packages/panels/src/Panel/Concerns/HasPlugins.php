<?php

declare(strict_types=1);

namespace Sylament\Panels\Panel\Concerns;

use LogicException;
use Sylament\Panels\Contracts\Plugin;

trait HasPlugins
{
    /**
     * @var array<string, Plugin>
     */
    protected array $plugins = [];

    public function plugin(Plugin $plugin): static
    {
        $id = $plugin->getId();

        if (array_key_exists($id, $this->plugins)) {
            throw new LogicException(sprintf(
                'A plugin with the id [%s] is already registered for panel [%s] (%s); register each plugin once.',
                $id,
                $this->getId(),
                $this->plugins[$id]::class,
            ));
        }

        $plugin->register($this);
        $this->plugins[$id] = $plugin;

        return $this;
    }

    /**
     * @param array<Plugin> $plugins
     */
    public function plugins(array $plugins): static
    {
        foreach ($plugins as $plugin) {
            $this->plugin($plugin);
        }

        return $this;
    }

    /**
     * @return array<string, Plugin>
     */
    public function getPlugins(): array
    {
        return $this->plugins;
    }

    public function getPlugin(string $id): Plugin
    {
        return $this->getPlugins()[$id] ?? throw new LogicException("Plugin [{$id}] is not registered for panel [{$this->getId()}].");
    }

    public function hasPlugin(string $id): bool
    {
        return array_key_exists($id, $this->getPlugins());
    }
}
