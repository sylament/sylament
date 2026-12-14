<?php

declare(strict_types=1);

namespace Sylament\Panels\Resources\RelationManagers\Concerns;

use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\UX\LiveComponent\Attribute\PostHydrate;
use Symfony\UX\TwigComponent\Attribute\PostMount;

trait CanAuthorizeAccess
{
    #[PostMount(priority: 100)]
    #[PostHydrate(priority: 100)]
    public function bootCanAuthorizeAccess(): void
    {
        // Security: a signed snapshot binds no user and survives a revoked access, so every request re-asks the manager's own answer.
        if (! static::canViewForRecord($this->getOwnerRecord(), $this->getPageClass())) {
            throw new AccessDeniedHttpException();
        }
    }
}
