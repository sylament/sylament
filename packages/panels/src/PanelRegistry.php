<?php

declare(strict_types=1);

namespace Sylament\Panels;

use LogicException;
use Sylament\Panels\Exceptions\NoDefaultPanelSetException;

class PanelRegistry
{
    /**
     * @var array<string, Panel>|null
     */
    private ?array $panels = null;

    /**
     * @var array<string, class-string<PanelProvider>>
     */
    private array $providerClasses = [];

    private bool $building = false;

    /**
     * @var class-string<PanelProvider>|null
     */
    private ?string $buildingProvider = null;

    /**
     * @param iterable<PanelProvider> $providers
     */
    public function __construct(
        private readonly iterable $providers,
    ) {
    }

    /**
     * @return array<string, Panel>
     */
    public function all(): array
    {
        if ($this->panels !== null) {
            return $this->panels;
        }

        if ($this->building) {
            throw new LogicException(sprintf(
                "The panels were asked for while %s builds a panel, so none exists yet: a provider's panel() and a plugin's register() it runs must not read the panels, as Resource::getPanel(), Resource::getUrl() without a panel, Page::getPanel() and CurrentPanel::get() do. Use the Panel that panel() or register() receives instead.",
                $this->buildingProvider !== null ? $this->buildingProvider . '::panel()' : 'a panel provider',
            ));
        }

        $panels = [];
        $this->building = true;

        try {
            foreach ($this->providers as $provider) {
                $this->buildingProvider = $provider::class;
                $panel = $provider->panel(Panel::make());
                $id = $panel->getId();

                if (isset($panels[$id])) {
                    throw new LogicException(sprintf(
                        'Panel "%s" is registered by both %s and %s.',
                        $id,
                        $this->providerClasses[$id],
                        $provider::class,
                    ));
                }

                $panels[$id] = $panel;
                $this->providerClasses[$id] = $provider::class;
                $this->buildingProvider = null;
            }
        } finally {
            $this->building = false;
            $this->buildingProvider = null;
        }

        return $this->panels = $panels;
    }

    /**
     * Whether a provider's `panel()` is running, so a reader of the current panel answers for no panel instead of reaching `all()`'s re-entry guard.
     *
     * @internal
     */
    public function isBuilding(): bool
    {
        return $this->building;
    }

    public function get(?string $id): ?Panel
    {
        if ($id === null) {
            return null;
        }

        return $this->all()[$id] ?? null;
    }

    public function getDefault(): Panel
    {
        foreach ($this->all() as $panel) {
            if ($panel->isDefault()) {
                return $panel;
            }
        }

        throw new NoDefaultPanelSetException('No default panel is set. You may do this with the `default()` method inside a panel provider.');
    }

    /**
     * @return class-string<PanelProvider>
     */
    public function getProviderClass(string $id): string
    {
        $this->all();

        return $this->providerClasses[$id] ?? throw new LogicException(sprintf('No panel with the ID "%s" is registered.', $id));
    }
}
