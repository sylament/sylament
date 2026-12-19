<?php

declare(strict_types=1);

namespace Sylament\Panels\Resources\RelationManagers\Concerns;

use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\UX\LiveComponent\Attribute\PostHydrate;
use Symfony\UX\TwigComponent\Attribute\PostMount;

trait CanAuthorizeAccess
{
    protected bool $hasAuthorizedAccess = false;

    /**
     * @var array<string, true>
     */
    private array $hydratedAccessProps = [];

    #[PostMount(priority: 100)]
    #[PostHydrate(priority: 100)]
    public function bootCanAuthorizeAccess(): void
    {
        if ($this->hasAuthorizedAccess) {
            return;
        }

        // Security: a signed snapshot binds no user and survives a revoked access, so every request re-asks the manager's own answer.
        if (! $this->canViewForRecord($this->getOwnerRecord(), $this->getPageClass())) {
            throw new AccessDeniedHttpException();
        }

        $this->hasAuthorizedAccess = true;
    }

    /**
     * The hydrate callback of each prop the check reads calls it once the prop is set.
     *
     * @internal
     */
    protected function authorizeAccessOnceHydrated(string $prop): void
    {
        $this->hydratedAccessProps[$prop] = true;

        // Security: UX runs every onUpdated hook after the last prop hydrates, so the last of these four to arrive runs the check, in whatever order UX hydrates them.
        if (isset($this->hydratedAccessProps['ownerRecord'], $this->hydratedAccessProps['pageClass'], $this->hydratedAccessProps['parentRecords'], $this->hydratedAccessProps['panelId'])) {
            $this->bootCanAuthorizeAccess();
        }
    }
}
