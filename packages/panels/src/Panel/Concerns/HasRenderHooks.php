<?php

declare(strict_types=1);

namespace Sylament\Panels\Panel\Concerns;

use Closure;

trait HasRenderHooks
{
    /**
     * @var array<string, list<array{hook: Closure, scopes: array<string>}>>
     */
    protected array $renderHooks = [];

    /**
     * @internal memo: the hooks in the shape `getRenderHooks()` answers, filled as each is registered
     *
     * @var array<string, array<string, array<int, Closure>>>
     */
    protected array $renderHooksByScope = [];

    /**
     * @param string|array<string>|null $scopes
     */
    public function renderHook(string $name, Closure $hook, string|array|null $scopes = null): static
    {
        $scopes ??= [''];

        if (!is_array($scopes)) {
            $scopes = [$scopes];
        }

        $this->renderHooks[$name][] = ['hook' => $hook, 'scopes' => $scopes];
        $hookIndex = array_key_last($this->renderHooks[$name]);

        foreach ($scopes as $scopeName) {
            $this->renderHooksByScope[$name][$scopeName][$hookIndex] = $hook;
        }

        return $this;
    }

    /**
     * @internal the shape `CurrentOverrides::getRenderHooks()` hands the view manager
     *
     * @return array<string, array<string, array<int, Closure>>>
     */
    public function getRenderHooks(): array
    {
        return $this->renderHooksByScope;
    }
}
