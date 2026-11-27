<?php

declare(strict_types=1);

namespace Sylament\Support\Twig;

use Closure;
use LogicException;
use Sylament\Support\Contracts\CurrentRenderHooks;
use Sylament\Support\Evaluation\Invoker;
use Throwable;
use Twig\Markup;

use function Sylament\Support\wrap;

class ViewManager
{
    /**
     * @var array<string, array<string, array<int, Closure>>>
     */
    protected array $renderHooks = [];

    protected int $renderHookIndex = 0;

    /**
     * @internal machinery state: whether the providers have registered their hooks
     */
    protected bool $hasCalledRenderHookProviders = false;

    /**
     * @internal machinery state: whether a provider's `renderHooks()` is running, the only time a registration is accepted
     */
    protected bool $isRegisteringRenderHooks = false;

    /**
     * @param iterable<RenderHookProvider> $providers
     */
    public function __construct(
        private readonly iterable $providers,
        private readonly Invoker $invoker,
        private readonly TemplateRenderer $templateRenderer,
        private readonly CurrentRenderHooks $currentRenderHooks,
    ) {
    }

    /**
     * @param string|array<string>|null $scopes
     *
     * @throws LogicException when no provider's `renderHooks()` is running, because a registration from the request path would add the hook again on every request a worker serves
     */
    public function registerRenderHook(string $name, Closure $hook, string|array|null $scopes = null): void
    {
        if (!$this->isRegisteringRenderHooks) {
            throw new LogicException(sprintf("The render hook [%s] was registered outside a RenderHookProvider: register an app-wide hook in a RenderHookProvider's renderHooks(), or one panel's through Panel::renderHook(), because a registration from the request path adds the hook again on every request a worker serves.", $name));
        }

        $scopes ??= [''];

        if (!is_array($scopes)) {
            $scopes = [$scopes];
        }

        $hookIndex = $this->renderHookIndex++;

        foreach ($scopes as $scopeName) {
            $this->renderHooks[$name][$scopeName][$hookIndex] = $hook;
        }
    }

    /**
     * @param string|array<string>|null $scopes
     */
    public function hasRenderHook(string $name, string|array|null $scopes = null): bool
    {
        $this->callRenderHookProviders();

        $scopes = wrap($scopes);

        foreach ([$this->renderHooks, $this->currentRenderHooks->getRenderHooks()] as $renderHooks) {
            foreach (['', ...$scopes] as $scopeName) {
                if (($renderHooks[$name][$scopeName] ?? []) !== []) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * @param string|array<string>|null $scopes
     * @param array<string, mixed> $data
     */
    public function renderHook(string $name, string|array|null $scopes = null, array $data = []): Markup
    {
        $this->callRenderHookProviders();

        $scopes = wrap($scopes);
        $sources = [$this->renderHooks[$name] ?? [], $this->currentRenderHooks->getRenderHooks()[$name] ?? []];
        $renderedHooks = [[], []];

        $hooks = [];

        foreach (['', ...$scopes] as $scopeName) {
            foreach ($sources as $source => $scopedHooks) {
                foreach ($scopedHooks[$scopeName] ?? [] as $hookIndex => $hook) {
                    if (isset($renderedHooks[$source][$hookIndex])) {
                        continue;
                    }

                    $renderedHooks[$source][$hookIndex] = true;

                    $hooks[] = $this->renderHookOutput($name, $this->invoker->call($hook, namedInjections: ['data' => $data, 'scopes' => $scopes], context: "render hook {$name}"));
                }
            }
        }

        return new Markup(implode('', $hooks), $this->templateRenderer->getCharset());
    }

    private function callRenderHookProviders(): void
    {
        if ($this->hasCalledRenderHookProviders) {
            return;
        }

        $this->hasCalledRenderHookProviders = true;
        $this->isRegisteringRenderHooks = true;

        try {
            foreach ($this->providers as $provider) {
                $provider->renderHooks($this);
            }
        } catch (Throwable $throwable) {
            $this->renderHooks = [];
            $this->renderHookIndex = 0;
            $this->hasCalledRenderHookProviders = false;

            throw $throwable;
        } finally {
            $this->isRegisteringRenderHooks = false;
        }
    }

    private function renderHookOutput(string $name, mixed $output): string
    {
        return match (true) {
            $output === null => '',
            is_string($output), $output instanceof Markup => (string) $output,
            $output instanceof Template => (string) $this->templateRenderer->render($output),
            default => throw new LogicException(sprintf('The render hook [%s] returned %s; a hook returns a string of HTML, a Markup, a Template or null.', $name, get_debug_type($output))),
        };
    }
}
