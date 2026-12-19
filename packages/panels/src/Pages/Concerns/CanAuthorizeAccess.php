<?php

declare(strict_types=1);

namespace Sylament\Panels\Pages\Concerns;

use Sylament\Support\Authorization\AccessDecisions;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\UX\LiveComponent\Attribute\PostHydrate;
use Symfony\UX\TwigComponent\Attribute\PostMount;

trait CanAuthorizeAccess
{
    /**
     * @internal set once the check passes, so a request runs it once
     */
    protected bool $hasAuthorizedAccess = false;

    /**
     * @var array<string, true>
     */
    private array $hydratedAccessProps = [];

    /**
     * @throws AccessDeniedHttpException when the page refuses the signed-in user
     */
    #[PostMount(priority: 100)]
    public function mountCanAuthorizeAccess(): void
    {
        $this->authorizeAccessOnce();
    }

    /**
     * Runs the check on a live request whose hydration did not report every prop the check reads.
     *
     * @throws AccessDeniedHttpException when the page refuses the signed-in user
     */
    #[PostHydrate(priority: 100)]
    public function hydrateCanAuthorizeAccess(): void
    {
        $this->authorizeAccessOnce();
    }

    /**
     * Whether the signed-in user may open this page. Navigation and the band ask an unmounted instance, so an override
     * reads the services its class receives, never the page's live props.
     */
    public function canAccess(): bool
    {
        return true;
    }

    /**
     * The hydrate callback of each prop the check reads calls it once the prop is set.
     *
     * @internal
     *
     * @throws AccessDeniedHttpException when the page refuses the signed-in user
     */
    protected function authorizeAccessOnceHydrated(string $prop): void
    {
        $this->hydratedAccessProps[$prop] = true;

        // Security: UX runs every onUpdated hook after the last prop hydrates, so the last of the props the check reads to arrive runs it, in whatever order UX hydrates them.
        if (array_diff($this->getAccessCheckedProps(), array_keys($this->hydratedAccessProps)) === []) {
            $this->authorizeAccessOnce();
        }
    }

    /**
     * The props whose hydrate callbacks report to {@see authorizeAccessOnceHydrated()}.
     *
     * @internal
     *
     * @return list<string>
     */
    protected function getAccessCheckedProps(): array
    {
        return ['panelId'];
    }

    /**
     * What the check asks, in order; a resource page asks its resource and its parents before its own gate.
     *
     * @internal
     *
     * @throws AccessDeniedHttpException when the page refuses the signed-in user
     */
    protected function authorizePageAccess(): void
    {
        if (! $this->canAccess()) {
            throw AccessDecisions::denial();
        }
    }

    /**
     * A page's `mount()` calls it once the props the check reads are set, before work a refused user must not reach.
     *
     * @internal
     *
     * @throws AccessDeniedHttpException when the page refuses the signed-in user
     */
    protected function authorizeAccessOnce(): void
    {
        if ($this->hasAuthorizedAccess) {
            return;
        }

        // Security: a signed snapshot binds no user and survives a revoked access, so every request asks again.
        $this->authorizePageAccess();

        $this->hasAuthorizedAccess = true;
    }
}
