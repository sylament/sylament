<?php

declare(strict_types=1);

namespace Sylament\Panels;

use LogicException;
use Sylament\Support\Configuration\ComponentManager;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class CurrentPanel
{
    public function __construct(
        private readonly RequestStack $requests,
        private readonly PanelRegistry $registry,
        private readonly ComponentManager $components,
    ) {}

    public function get(): ?Panel
    {
        $id = $this->requests->getCurrentRequest()?->attributes->get('_sylament_panel')
            ?? $this->requests->getMainRequest()?->attributes->get('_sylament_panel');

        if ($id === null) {
            return null;
        }

        if (! is_string($id)) {
            throw new LogicException('The `_sylament_panel` request attribute must be a panel id string.');
        }

        return $this->registry->get($id)
            ?? throw new LogicException(sprintf('The request carries panel "%s" but no such panel is registered.', $id));
    }

    /**
     * Makes a panel the current one for the request a live component was hydrated in,
     * refusing a host the panel is not served on.
     *
     * @internal
     */
    public function restore(string $panelId): void
    {
        $request = $this->requests->getCurrentRequest();

        if (! $request instanceof Request) {
            return;
        }

        $request->attributes->set('_sylament_panel', $panelId);
        $domains = array_map(mb_strtolower(...), $this->get()?->getDomains() ?? []);

        if ($domains !== [] && ! in_array($request->getHost(), $domains, true)) {
            throw new NotFoundHttpException(sprintf('Panel "%s" is not served on host "%s".', $panelId, $request->getHost()));
        }
    }

    /**
     * Boots the current panel at most once per main request, its `configureUsing()` calls landing in the component manager's request layer.
     *
     * @internal
     */
    public function boot(): void
    {
        $request = $this->requests->getMainRequest();
        $panel = $this->get();

        if (!$request instanceof Request || ! $panel instanceof Panel || $request->attributes->has('_sylament_booted_panel')) {
            return;
        }

        $request->attributes->set('_sylament_booted_panel', $panel->getId());

        $this->components->withinRequest(static function () use ($panel): void {
            $panel->boot();
        });
    }
}
