<?php

declare(strict_types=1);

namespace Sylament\Schemas\State;

use Sylament\Schemas\Components\Component;
use Sylament\Schemas\Schema;

class Set
{
    protected bool $shouldSkipComponentsChildSchemasWhileSearching = true;

    public function __construct(
        protected readonly Component $component,
    ) {}

    public function __invoke(string|Component $path, mixed $state, bool $isAbsolute = false, bool $shouldCallUpdatedHooks = false): mixed
    {
        $path = $this->component->resolveRelativeStatePath($path, $isAbsolute);

        $component = ($this->component->getStatePath() === $path)
            ? $this->component
            : $this->component->getRootContainer()->getComponentByStatePath(
                $path,
                $this->shouldSkipComponentsChildSchemasWhileSearching ? [$this->component] : [],
            );

        $state = $this->component->evaluate($state);

        // What only displays at the path takes nothing, but a field beneath it does.
        if ($component?->isStateBound() === false && $this->hasStateBoundComponentBeneath($path, $this->component->getRootContainer())) {
            $component = null;
        }

        if ($component instanceof Component) {
            $component->state($state);

            if ($shouldCallUpdatedHooks) {
                $component->callAfterStateUpdatedHooks();
            }
        } else {
            $this->setOnHost($path, $state);
        }

        return $state;
    }

    /**
     * Looks among the components that are built, since a closure may be building others from what the display shows.
     */
    private function hasStateBoundComponentBeneath(string $path, Schema $schema): bool
    {
        return array_any(
            $schema->getComponents(withActions: false),
            fn(Component $component): bool => (str_starts_with((string) $component->getStatePath(), "{$path}.") && $component->isStateBound())
                || array_any($component->getStateChildSchemas(shouldBuild: false), fn(Schema $childSchema): bool => $this->hasStateBoundComponentBeneath($path, $childSchema)),
        );
    }

    /**
     * Writes a path no field names, through the root schema where it lies beneath its state path: while the schema
     * is read off a record, what a closure sets is not for the host.
     */
    private function setOnHost(string $path, mixed $state): void
    {
        $accessor = $this->component->getPropertyAccessor();
        $root = $this->component->getRootContainer();
        $rootStatePath = (string) $root->getStatePath();

        if ($rootStatePath !== '' && str_starts_with($path, "{$rootStatePath}.")) {
            $rootState = $root->getRawState();
            $accessor->setInArray($rootState, mb_substr($path, mb_strlen($rootStatePath) + 1), $state);
            $root->rawState($rootState);

            return;
        }

        $accessor->set($this->component->getLiveComponent(), $path, $state);
    }

    public function skipComponentsChildSchemasWhileSearching(bool $condition = true): static
    {
        $this->shouldSkipComponentsChildSchemasWhileSearching = $condition;

        return $this;
    }
}
