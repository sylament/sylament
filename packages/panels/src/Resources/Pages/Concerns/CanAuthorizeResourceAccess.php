<?php

declare(strict_types=1);

namespace Sylament\Panels\Resources\Pages\Concerns;

use Sylament\Support\Authorization\AccessDecisions;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

trait CanAuthorizeResourceAccess
{
    /**
     * @throws AccessDeniedHttpException when the page's resource refuses `canAccess()`
     */
    public function authorizeResourceAccess(): void
    {
        $resource = $this->getResourceInstance();

        if (! $resource->canAccess()) {
            throw AccessDecisions::denial(subject: $resource->getRecordClass());
        }
    }
}
