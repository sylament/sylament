<?php

declare(strict_types=1);

namespace Sylament\Panels\Pages\Concerns;

trait CanAuthorizeAccess
{
    /**
     * Whether the signed-in user may open this page. Navigation and the band ask an unmounted instance, so an override
     * reads the services its class receives, never the page's live props.
     */
    public function canAccess(): bool
    {
        return true;
    }
}
