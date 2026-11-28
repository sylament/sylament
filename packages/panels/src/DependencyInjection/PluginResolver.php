<?php

declare(strict_types=1);

namespace Sylament\Panels\DependencyInjection;

use LogicException;
use Psr\Container\ContainerInterface;
use Sylament\Panels\Contracts\Plugin;
use Sylament\Panels\CurrentPanel;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelRegistry;
use Sylament\Support\DependencyInjection\Concerns\HasStaticInstance;
use Sylament\Support\DependencyInjection\Contracts\StaticInstance;

/**
 * @internal
 */
class PluginResolver implements StaticInstance
{
    use HasStaticInstance;

    public function __construct(
        private readonly ?ContainerInterface $plugins = null,
        private readonly ?CurrentPanel $currentPanel = null,
        private readonly ?PanelRegistry $registry = null,
    ) {
    }

    public static function resolve(): self
    {
        if (!self::$instance instanceof self) {
            self::setInstance(new self());
        }

        return self::getInstance();
    }

    /**
     * @template T of Plugin
     * @param class-string<T> $class
     * @return T
     */
    public function instantiate(string $class): Plugin
    {
        if (!$this->plugins instanceof ContainerInterface) {
            return new $class();
        }

        if (!$this->plugins->has($class)) {
            throw new LogicException(sprintf(
                'The plugin class "%1$s" is not a registered service, so make() cannot build it with its services. Register it, for example with $services->load(\'App\\\\Plugins\\\\\', \'../src/Plugins/\')->autowire()->autoconfigure() in config/services.php, or $services->set(%1$s::class)->autowire()->autoconfigure() in its bundle\'s loadExtension().',
                $class,
            ));
        }

        $plugin = $this->plugins->get($class);

        assert($plugin instanceof $class);

        return $plugin;
    }

    /**
     * @param class-string<Plugin> $pluginClass
     */
    public function getCurrentPanel(string $pluginClass): Panel
    {
        if ($this->registry?->isBuilding() === true) {
            throw new LogicException(sprintf(
                '%1$s::get() was called without a panel while the panels are being built, in a provider\'s panel() or a plugin\'s register(), when no panel can be current yet: pass the panel, %1$s::get($panel).',
                $pluginClass,
            ));
        }

        return $this->currentPanel?->get() ?? throw new LogicException(sprintf(
            '%1$s::get() found no current panel: it runs outside a panel request here (a console command, a live component of the application\'s own, a test\'s mount): pass the panel, %1$s::get($panel).',
            $pluginClass,
        ));
    }
}
