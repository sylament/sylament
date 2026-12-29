<?php

declare(strict_types=1);

namespace Sylament\Schemas\Components\Concerns;

use Closure;
use Sylament\Actions\Action;
use Sylament\Actions\ActionGroup;
use Sylament\Schemas\Components\Component;
use Sylament\Schemas\Components\Contracts\HasValidationConstraints;
use Sylament\Schemas\Schema;
use Sylament\Support\Twig\Template;
use Symfony\Contracts\Translation\TranslatableInterface;
use Twig\Markup;

trait HasChildComponents
{
    /**
     * @var array<string, Schema|array<Component|Action|ActionGroup|string|Markup|Template|TranslatableInterface>|Component|Action|ActionGroup|string|Markup|Template|TranslatableInterface|Closure|null>
     */
    protected array $childComponents = [];

    /**
     * @var array<array-key, Schema>|null
     */
    protected ?array $cachedDefaultChildSchemas = null;

    /**
     * @param Schema|array<Component|Action|ActionGroup|string|Markup|Template|TranslatableInterface>|Component|Action|ActionGroup|string|Markup|Template|TranslatableInterface|Closure|null $components
     */
    public function components(Schema|array|Component|Action|ActionGroup|string|Markup|Template|TranslatableInterface|Closure|null $components): static
    {
        $this->childComponents($components);

        return $this;
    }

    /**
     * @param Schema|array<Component|Action|ActionGroup|string|Markup|Template|TranslatableInterface>|Component|Action|ActionGroup|string|Markup|Template|TranslatableInterface|Closure|null $components
     */
    public function childComponents(Schema|array|Component|Action|ActionGroup|string|Markup|Template|TranslatableInterface|Closure|null $components, string $key = 'default'): static
    {
        $this->childComponents[$key] = $components;
        $this->cachedDefaultChildSchemas = null;

        return $this;
    }

    /**
     * The child schemas configured on this component: the whole cached default map
     * for the `default` key, then one per other set key. A component
     * with no child components returns an empty array — it never materializes the
     * implicit `default` schema (that only happens on an explicit
     * {@see getChildSchema()} call), so state walks don't spawn phantom schemas.
     *
     * @return array<Schema>
     */
    public function getChildSchemas(): array
    {
        $schemas = [];

        foreach (array_keys($this->childComponents) as $key) {
            if ($key === 'default') {
                foreach ($this->getCachedDefaultChildSchemas() as $defaultSchema) {
                    $schemas[] = $defaultSchema;
                }

                continue;
            }

            $schema = $this->getChildSchema((string) $key);

            if ($schema instanceof Schema) {
                $schemas[] = $schema;
            }
        }

        return $schemas;
    }

    /**
     * Whether any component nested under this one holds state at a path of its own —
     * at any depth, through any child-schema key. A leaf decorated with a path-less
     * child schema (`helperText()`, `belowContent()`, …) owns none, so it stays
     * a leaf, as it does beside a component that only displays.
     */
    public function hasPathBearingDescendants(): bool
    {
        foreach ($this->getChildSchemas() as $childSchema) {
            foreach ($childSchema->getFlatComponents(withActions: false) as $descendant) {
                if ($descendant->isStateBound()) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Whether a component nested under this one is state-bound, null when none has a state path. The walk stops at
     * the first that is and caches no child schema it had to build, because it may run before the state a closure
     * builds them from is written. The answer found beneath a component is handed to it, so no level is walked twice.
     */
    private function hasStateBoundDescendants(): ?bool
    {
        $isCached = $this->cachedDefaultChildSchemas !== null;
        $isStateBound = null;

        try {
            foreach ($this->getChildSchemas() as $childSchema) {
                foreach ($childSchema->getComponents(withActions: false) as $component) {
                    if ($component instanceof HasValidationConstraints && $component->isStateBound()) {
                        return true;
                    }

                    $isDescendantStateBound = $component->hasStateBoundDescendants();

                    if ($isDescendantStateBound === true) {
                        return true;
                    }

                    if (! $component->hasStatePath()) {
                        $isStateBound ??= $isDescendantStateBound;

                        continue;
                    }

                    if ($component->assumeStateBound($isDescendantStateBound ?? true, $component->isStateBound(...))) {
                        return true;
                    }

                    $isStateBound = false;
                }
            }
        } finally {
            if (! $isCached) {
                $this->cachedDefaultChildSchemas = null;
            }
        }

        return $isStateBound;
    }

    /**
     * Whether this component's own dehydrated value is the record value for every
     * path beneath its own — the record walks treat it as a leaf even though it
     * has path-bearing descendants, and refuse a foreign component whose path
     * nests under it. Repeater-shaped components override this to true.
     */
    public function ownsRecordSubtree(): bool
    {
        return false;
    }

    /**
     * Whether this owner's own walks route a relationship hook declared at
     * `$path` — owner-relative, this component's record path stripped. An owner
     * answering true takes delegation of that hook, so the map dropping the path
     * is the owner speaking for it rather than the hook having nowhere to fire.
     * An owner must answer from the same walk that routes, so the two cannot
     * drift apart.
     */
    public function routesNestedRelationshipHookAt(string $path): bool
    {
        return false;
    }

    public function getChildSchema(?string $key = null): ?Schema
    {
        if (($key !== null) && ($key !== 'default') && !array_key_exists($key, $this->childComponents)) {
            return $this->getCachedDefaultChildSchemas()[$key] ?? null;
        }

        $key ??= 'default';

        $components = $this->evaluate($this->childComponents[$key] ?? []) ?: [];
        if ($components === []) {
            return $key === 'default'
                ? $this->configureChildSchema(
                    $this->makeChildSchema($key),
                    $key,
                )
                : null;
        }

        if ($components instanceof Schema) {
            return $this->configureChildSchema(
                $components
                    ->liveComponent($this->getLiveComponentOrNull())
                    ->parentComponent($this),
                $key,
            );
        }

        return $this->configureChildSchema(
            $this->makeChildSchema($key)
                ->components($components),
            $key,
        );
    }

    /**
     * @return array<array-key, Schema>
     */
    public function getDefaultChildSchemas(): array
    {
        $schema = $this->getChildSchema();

        return $schema instanceof Schema ? ['default' => $schema] : [];
    }

    public function clearCachedChildSchemas(): void
    {
        $this->cachedDefaultChildSchemas = null;
    }

    /**
     * @return array<array-key, Schema>
     */
    protected function getCachedDefaultChildSchemas(): array
    {
        if (($this->cachedDefaultChildSchemas !== null) && $this->areCachedDefaultChildSchemasFresh()) {
            return $this->cachedDefaultChildSchemas;
        }

        return $this->cachedDefaultChildSchemas = $this->getDefaultChildSchemas();
    }

    /**
     * Components whose child schemas derive from state — repeaters and their kin —
     * override this to compare the current state against the snapshot taken when
     * the cache was built, so the cache invalidates itself with no explicit
     * {@see clearCachedChildSchemas()} call.
     */
    protected function areCachedDefaultChildSchemasFresh(): bool
    {
        return true;
    }

    protected function cloneChildComponents(): static
    {
        $this->cachedDefaultChildSchemas = null;

        foreach ($this->childComponents as $key => $childComponents) {
            if (is_array($childComponents)) {
                $this->childComponents[$key] = array_map(
                    static fn(Component|Action|ActionGroup|string|Markup|Template|TranslatableInterface $component): Component|Action|ActionGroup|string|Markup|Template|TranslatableInterface => match (true) {
                        $component instanceof Component, $component instanceof Action, $component instanceof ActionGroup => $component->getClone(),
                        default => $component,
                    },
                    $childComponents,
                );
            } elseif (
                ($childComponents instanceof Component)
                || ($childComponents instanceof Action)
                || ($childComponents instanceof ActionGroup)
                || ($childComponents instanceof Schema)
            ) {
                $this->childComponents[$key] = $childComponents->getClone();
            }
        }

        return $this;
    }

    protected function makeChildSchema(string $key): Schema
    {
        return Schema::make($this->getLiveComponentOrNull())
            ->parentComponent($this);
    }

    protected function configureChildSchema(Schema $schema, string $key): Schema
    {
        return $schema;
    }
}
