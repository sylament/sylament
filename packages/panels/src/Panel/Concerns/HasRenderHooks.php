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
     * @param string|array<string>|null $scopes
     */
    public function renderHook(string $name, Closure $hook, string|array|null $scopes = null): static
    {
        $scopes ??= [''];

        if (!is_array($scopes)) {
            $scopes = [$scopes];
        }

        $this->renderHooks[$name][] = ['hook' => $hook, 'scopes' => $scopes];

        return $this;
    }

    /**
     * @internal the shape `CurrentRenderHooks` hands the view manager
     *
     * @return array<string, array<string, array<int, Closure>>>
     */
    public function getRenderHooks(): array
    {
        $renderHooks = [];

        foreach ($this->renderHooks as $name => $hooks) {
            foreach ($hooks as $hookIndex => $hook) {
                foreach ($hook['scopes'] as $scopeName) {
                    $renderHooks[$name][$scopeName][$hookIndex] = $hook['hook'];
                }
            }
        }

        return $renderHooks;
    }
}
